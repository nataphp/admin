<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Health;

use DateTimeInterface;
use Nata\I18n\Time;
use Nata\Log\Log;
use Nata\ORM\TableRegistry;
use Throwable;

/**
 * The last run of each scheduled command (command_runs), written around the
 * app's commands (started() and finished(), usually from its Command\App),
 * and whether a cron stopped: a command whose last success is older than
 * its limit, or whose last run failed, is a problem. The platform shows
 * report(), and a health URL answers 503 with problems().
 *
 * The app extends this class with COMMANDS: each scheduled command, its
 * label and the most minutes without a successful run (null: never late,
 * e.g. a yearly one).
 */
class Heartbeats {

/**
 * The scheduled commands: name => ['label' => …, 'max_minutes' => int|null].
 */
    const COMMANDS = [];

/**
 * The command runs table.
 */
    const RUNS = 'CommandRuns';

/**
 * Time zone of the labels.
 */
    const TIMEZONE = 'Europe/Lisbon';

/**
 * A command is running.
 */
    const STATUS_RUNNING = 'running';

/**
 * The last run worked.
 */
    const STATUS_OK = 'ok';

/**
 * The last run failed.
 */
    const STATUS_ERROR = 'error';

/**
 * Now.
 *
 * @var \Nata\I18n\Time
 */
    protected Time $_now;

/**
 * Constructor.
 *
 * @param \Nata\I18n\Time|null $now Now (tests).
 */
    public function __construct(?Time $now = null) {
        $this->_now = $now ? (clone $now)->timezone('UTC') : (new Time('now'))->timezone('UTC');
    }

/**
 * A command started. Never stops the command: a failure stays in the log.
 *
 * @param string $name Command name.
 * @return void
 */
    public function started(string $name): void {
        $this->_write($name, ['status' => static::STATUS_RUNNING, 'started_at' => $this->_utcNow(), 'finished_at' => null]);
    }

/**
 * A command finished.
 *
 * @param string $name Command name.
 * @param bool $success Whether it worked.
 * @param string $message Summary, or the error.
 * @return void
 */
    public function finished(string $name, bool $success, string $message = ''): void {
        $values = [
            'status' => $success ? static::STATUS_OK : static::STATUS_ERROR,
            'message' => mb_substr(trim($message), 0, 1000) ?: null,
            'finished_at' => $this->_utcNow(),
        ];
        if ($success) {
            $values['last_success_at'] = $values['finished_at'];
        }
        $this->_write($name, $values);
    }

/**
 * Every scheduled command with its last run and whether it is a problem.
 *
 * @return array<int, array{name: string, label: string, run: \Nata\ORM\Entity|null, problem: string|null, last_success_label: string}> Rows.
 */
    public function report(): array {
        $runs = [];
        foreach (TableRegistry::get(static::RUNS)->find()->all() as $run) {
            $runs[(string)$run->name] = $run;
        }
        $rows = [];
        foreach (static::COMMANDS as $name => $command) {
            $run = $runs[$name] ?? null;
            $rows[] = [
                'name' => $name,
                'label' => $command['label'],
                'run' => $run,
                'problem' => $this->problem($run, $command['max_minutes']),
                'last_success_label' => $run && $run->last_success_at ? $this->_local($run->last_success_at)->format('d/m/Y H:i') : '',
            ];
        }

        return $rows;
    }

/**
 * The problems, one line each ("name: reason").
 *
 * @return string[] Problems; empty when every cron runs.
 */
    public function problems(): array {
        $problems = [];
        foreach ($this->report() as $row) {
            if ($row['problem'] !== null) {
                $problems[] = $row['name'] . ': ' . $row['problem'];
            }
        }

        return $problems;
    }

/**
 * What is wrong with a command, if anything.
 *
 * @param \Nata\ORM\Entity|null $run Last run.
 * @param int|null $maxMinutes Most minutes without a success.
 * @return string|null Reason, or null when fine.
 */
    public function problem($run, ?int $maxMinutes): ?string {
        if ($run && $run->status === static::STATUS_ERROR) {
            return __d('platform_admin', 'the last run failed');
        }
        if ($maxMinutes === null) {
            return null;
        }
        if (!$run || empty($run->last_success_at)) {
            return __d('platform_admin', 'never ran successfully');
        }
        $minutes = intdiv($this->_now->getTimestamp() - $this->_local($run->last_success_at)->getTimestamp(), 60);
        if ($minutes > $maxMinutes) {
            return __d('platform_admin', 'no success for {0} (limit: {1})', [static::duration($minutes), static::duration($maxMinutes)]);
        }

        return null;
    }

/**
 * A number of minutes for reading: "45 min", "26 h", "3 dias".
 *
 * @param int $minutes Minutes.
 * @return string Duration.
 */
    public static function duration(int $minutes): string {
        if ($minutes < 120) {
            return __d('platform_admin', '{0} min', [$minutes]);
        }
        $hours = intdiv($minutes, 60);
        if ($hours < 48) {
            return __d('platform_admin', '{0} h', [$hours]);
        }

        return __d('platform_admin', '{0} days', [intdiv($hours, 24)]);
    }

/**
 * Upsert the row of a command.
 *
 * @param string $name Command name.
 * @param array $values Columns.
 * @return void
 */
    protected function _write(string $name, array $values): void {
        try {
            $table = TableRegistry::get(static::RUNS);
            $run = $table->find()->where([static::RUNS . '.name' => $name])->first()
                ?? $table->newEntity(['name' => $name, 'started_at' => $this->_utcNow()]);
            foreach ($values as $column => $value) {
                $run->{$column} = $value;
            }
            $table->save($run);
        } catch (Throwable $throwable) {
            Log::write('warning', 'Heartbeat of ' . $name . ' not written: ' . $throwable->getMessage());
        }
    }

/**
 * A stored UTC datetime as Time, in TIMEZONE.
 *
 * @param \DateTimeInterface|string $value Stored value.
 * @return \Nata\I18n\Time Time.
 */
    protected function _local($value): Time {
        $time = $value instanceof DateTimeInterface
            ? new Time($value->format('Y-m-d H:i:s'), $value->getTimezone())
            : new Time((string)$value, 'UTC');

        return $time->timezone(static::TIMEZONE);
    }

/**
 * Now, UTC.
 *
 * @return string 'Y-m-d H:i:s'.
 */
    protected function _utcNow(): string {
        return $this->_now->format('Y-m-d H:i:s');
    }

}
