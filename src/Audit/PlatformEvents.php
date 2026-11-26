<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Audit;

use DateTimeInterface;
use Nata\I18n\Time;
use Nata\Log\Log;
use Nata\ORM\TableRegistry;
use Throwable;

/**
 * The platform's record (platform_events): what the platform did to a
 * tenant (created, suspended, reactivated, deleted, invited…), the support
 * access (allowed, withdrawn, started, ended) and every request that
 * changes something during a support session (its method and path).
 *
 * Never the contents: no form data, no query string (a search may carry a
 * name), only who, which tenant, a short detail and the path. The tenant's
 * and the actor's names are copied, so a line outlives a deleted tenant or
 * user. Recording never stops the action: a failure stays in the log.
 *
 * An app adds its own events (a plan, a trial) with record() and their
 * labels by extending labels().
 */
class PlatformEvents {

/**
 * The table (the plugin's).
 */
    const TABLE = 'PlatformAdmin.PlatformEvents';

/**
 * Time zone of the dates in the filters.
 */
    const TIMEZONE = 'Europe/Lisbon';

/**
 * Lines per page in page().
 */
    const PER_PAGE = 50;

/**
 * Requests that change something, recorded during a support session.
 */
    const MUTATING = ['POST', 'PUT', 'PATCH', 'DELETE'];

    const SUPPORT_ALLOWED = 'support.allowed';
    const SUPPORT_WITHDRAWN = 'support.withdrawn';
    const SUPPORT_STARTED = 'support.started';
    const SUPPORT_ENDED = 'support.ended';
    const SUPPORT_REQUEST = 'support.request';
    const TENANT_CREATED = 'tenant.created';
    const TENANT_SUSPENDED = 'tenant.suspended';
    const TENANT_REACTIVATED = 'tenant.reactivated';
    const TENANT_DELETED = 'tenant.deleted';
    const USER_INVITED = 'user.invited';

/**
 * Now (tests fix it).
 *
 * @var \Nata\I18n\Time
 */
    protected Time $_now;

/**
 * Constructor.
 *
 * @param \Nata\I18n\Time|null $now Now.
 */
    public function __construct(?Time $now = null) {
        $this->_now = $now ?? new Time('now');
    }

/**
 * The label of each event, for the lists and the filter.
 *
 * @return array<string, string> Event => label.
 */
    public function labels(): array {
        return [
            self::TENANT_CREATED => __d('platform_admin', 'Account created'),
            self::TENANT_SUSPENDED => __d('platform_admin', 'Account suspended'),
            self::TENANT_REACTIVATED => __d('platform_admin', 'Account reactivated'),
            self::TENANT_DELETED => __d('platform_admin', 'Account deleted'),
            self::USER_INVITED => __d('platform_admin', 'Invitation sent'),
            self::SUPPORT_ALLOWED => __d('platform_admin', 'Support access allowed'),
            self::SUPPORT_WITHDRAWN => __d('platform_admin', 'Support access withdrawn'),
            self::SUPPORT_STARTED => __d('platform_admin', 'Support session started'),
            self::SUPPORT_ENDED => __d('platform_admin', 'Support session ended'),
            self::SUPPORT_REQUEST => __d('platform_admin', 'Change during support'),
        ];
    }

/**
 * The kinds of the record's filter: value => label. A value ending in '.'
 * is a group (all the events that start with it). An app adds its own by
 * extending it.
 *
 * @return array<string, string> Value => label.
 */
    public function kinds(): array {
        return [
            'tenant.' => __d('platform_admin', 'Accounts'),
            'support.' => __d('platform_admin', 'Support access'),
            self::USER_INVITED => __d('platform_admin', 'Invitations'),
        ];
    }

/**
 * The label of an event.
 *
 * @param string $event Event.
 * @return string Label, or the event itself when unknown.
 */
    public function label(string $event): string {
        return $this->labels()[$event] ?? $event;
    }

/**
 * Lines ready to show: the line, its label and its detail.
 *
 * @param array<int, \PlatformAdmin\Model\Entity\PlatformEvent> $lines Lines.
 * @return array<int, array{line: \PlatformAdmin\Model\Entity\PlatformEvent, label: string, detail: string}> Rows.
 */
    public function rows(array $lines): array {
        $rows = [];
        foreach ($lines as $line) {
            $rows[] = ['line' => $line, 'label' => $this->label((string)$line->event), 'detail' => $this->detailLabel($line)];
        }

        return $rows;
    }

/**
 * The detail of a line, for reading: the kind of a support session and the
 * reason it ended are stored as keys.
 *
 * @param \PlatformAdmin\Model\Entity\PlatformEvent $line Line.
 * @return string Detail ('' when none).
 */
    public function detailLabel($line): string {
        $detail = (string)$line->detail;
        $keys = [
            self::SUPPORT_STARTED => [
                'setup' => __d('platform_admin', 'During setup'),
                'consented' => __d('platform_admin', 'Authorized'),
            ],
            self::SUPPORT_ENDED => [
                'left' => __d('platform_admin', 'left'),
                'withdrawn' => __d('platform_admin', 'authorization withdrawn'),
            ],
        ];

        return $keys[(string)$line->event][$detail] ?? $detail;
    }

/**
 * Record an event.
 *
 * @param string $event Event (one of the constants, or the app's).
 * @param array $data tenant (entity) or tenant_id and tenant_name; actor (entity) or actor_id and actor_name;
 *   support_session_id, subject_model, subject_id, detail, method, path, ip.
 * @return \PlatformAdmin\Model\Entity\PlatformEvent|null The line, or null when it could not be written.
 */
    public function record(string $event, array $data = []) {
        $tenant = $data['tenant'] ?? null;
        $actor = $data['actor'] ?? null;
        $row = [
            'event' => mb_substr($event, 0, 40),
            'tenant_id' => $tenant ? (int)$tenant->id : (isset($data['tenant_id']) ? (int)$data['tenant_id'] : null),
            'tenant_name' => self::_text($tenant ? $tenant->name : ($data['tenant_name'] ?? null), 190),
            'actor_id' => $actor ? (int)$actor->id : (isset($data['actor_id']) ? (int)$data['actor_id'] : null),
            'actor_name' => self::_text($actor ? $actor->name : ($data['actor_name'] ?? null), 190),
            'support_session_id' => isset($data['support_session_id']) ? (int)$data['support_session_id'] : null,
            'subject_model' => self::_text($data['subject_model'] ?? null, 60),
            'subject_id' => isset($data['subject_id']) ? (int)$data['subject_id'] : null,
            'detail' => self::_text($data['detail'] ?? null, 255),
            'method' => self::_text($data['method'] ?? null, 10),
            'path' => self::_text($data['path'] ?? null, 255),
            'ip_address' => self::_text($data['ip'] ?? null, 45),
            'created' => (clone $this->_now)->timezone('UTC')->format('Y-m-d H:i:s'),
        ];
        try {
            $line = TableRegistry::get(static::TABLE)->save($row);

            return $line ?: null;
        } catch (Throwable $throwable) {
            Log::write('error', 'Platform event ' . $event . ' not recorded: ' . $throwable->getMessage());

            return null;
        }
    }

/**
 * Record a request of an operator during a support session, when it
 * changes something (MUTATING). Only the method and the path, without the
 * query string.
 *
 * @param \Nata\ORM\Entity $session Support session.
 * @param \Nata\ORM\Entity $operator The operator (their own user, or the copy).
 * @param \Nata\ORM\Entity $tenant The tenant of the session (SupportAccess::resolve()).
 * @param string $method HTTP method.
 * @param string $path Path, with or without the query string.
 * @param string|null $ip Client IP.
 * @return bool True when recorded.
 */
    public function recordRequest($session, $operator, $tenant, string $method, string $path, ?string $ip = null): bool {
        $method = strtoupper($method);
        if (!in_array($method, static::MUTATING, true)) {
            return false;
        }

        return $this->record(self::SUPPORT_REQUEST, [
            'tenant' => $tenant,
            'actor' => $operator,
            'support_session_id' => (int)$session->id,
            'method' => $method,
            'path' => strtok($path, '?') ?: '/',
            'ip' => $ip,
        ]) !== null;
    }

/**
 * The requests and other lines of a support session, oldest first.
 *
 * @param int $sessionId support_sessions.id.
 * @return \PlatformAdmin\Model\Entity\PlatformEvent[] Lines.
 */
    public function forSession(int $sessionId): array {
        return TableRegistry::get(static::TABLE)->find()
            ->where(['PlatformEvents.support_session_id' => $sessionId])
            ->order(['PlatformEvents.created' => 'ASC', 'PlatformEvents.id' => 'ASC'])
            ->all()
            ->toArray();
    }

/**
 * How many changes (requests) each support session made.
 *
 * @param int[] $sessionIds support_sessions.id.
 * @return array<int, int> Session id => requests (0 when none).
 */
    public function requestCounts(array $sessionIds): array {
        $counts = array_fill_keys(array_map('intval', $sessionIds), 0);
        if ($counts === []) {
            return [];
        }
        $rows = TableRegistry::get(static::TABLE)->find()
            ->select(['PlatformEvents.id', 'PlatformEvents.support_session_id'])
            ->where(['PlatformEvents.support_session_id IN' => array_keys($counts), 'PlatformEvents.event' => self::SUPPORT_REQUEST])
            ->all();
        foreach ($rows as $row) {
            $counts[(int)$row->support_session_id]++;
        }

        return $counts;
    }

/**
 * The latest lines of a tenant, without the requests of the support
 * sessions (listed with each session), newest first.
 *
 * @param int $tenantId Tenant id.
 * @param int $limit How many.
 * @return \PlatformAdmin\Model\Entity\PlatformEvent[] Lines.
 */
    public function forTenant(int $tenantId, int $limit = 10): array {
        return TableRegistry::get(static::TABLE)->find()
            ->where(['PlatformEvents.tenant_id' => $tenantId, 'PlatformEvents.event !=' => self::SUPPORT_REQUEST])
            ->order(['PlatformEvents.created' => 'DESC', 'PlatformEvents.id' => 'DESC'])
            ->limit($limit)
            ->all()
            ->toArray();
    }

/**
 * A page of the record, newest first.
 *
 * @param array $filters tenant_id (int), event (an event, or a group ending in '.': 'support.'), requests (bool: include the requests).
 * @param int $page Page, from 1.
 * @return array{events: \PlatformAdmin\Model\Entity\PlatformEvent[], total: int, page: int, pages: int} Page.
 */
    public function page(array $filters, int $page = 1): array {
        $query = TableRegistry::get(static::TABLE)->find();
        $conditions = [];
        if (!empty($filters['tenant_id'])) {
            $conditions['PlatformEvents.tenant_id'] = (int)$filters['tenant_id'];
        }
        $event = (string)($filters['event'] ?? '');
        if ($event !== '' && str_ends_with($event, '.')) {
            $conditions['PlatformEvents.event LIKE'] = $event . '%';
        } elseif ($event !== '') {
            $conditions['PlatformEvents.event'] = $event;
        }
        if (empty($filters['requests']) && $event !== self::SUPPORT_REQUEST) {
            $conditions['PlatformEvents.event !='] = self::SUPPORT_REQUEST;
        }
        if ($conditions !== []) {
            $query->where($conditions);
        }
        $total = (clone $query)->count();
        $pages = max(1, (int)ceil($total / static::PER_PAGE));
        $page = min(max(1, $page), $pages);
        $events = $query
            ->order(['PlatformEvents.created' => 'DESC', 'PlatformEvents.id' => 'DESC'])
            ->limit(static::PER_PAGE)
            ->offset(($page - 1) * static::PER_PAGE)
            ->all()
            ->toArray();

        return ['events' => $events, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

/**
 * What a support session saved, by table, for reading: "Serviços: 3".
 * Tables with the same name add up; an unnamed table shows as itself.
 *
 * @param array<string, int> $versions Table => versions (versionsDuring()).
 * @param array<string, string> $names Table => name.
 * @return string[] Labels.
 */
    public function versionLabels(array $versions, array $names): array {
        $totals = [];
        foreach ($versions as $model => $count) {
            $name = $names[$model] ?? $model;
            $totals[$name] = ($totals[$name] ?? 0) + $count;
        }
        $labels = [];
        foreach ($totals as $name => $count) {
            $labels[] = $name . ': ' . $count;
        }

        return $labels;
    }

/**
 * What a support session changed, from the history of the app's tables
 * (entity_versions, VersionedHistory): versions saved by the operator
 * between the start and the end of the session, counted by table. Empty
 * when the app keeps no history.
 *
 * @param \Nata\ORM\Entity $session Support session (user_id, started_at, ended_at or expires_at).
 * @return array<string, int> Table => versions saved.
 */
    public function versionsDuring($session): array {
        if (empty($session->user_id)) {
            return [];
        }
        $end = $session->ended_at ?: $session->expires_at;
        try {
            $rows = TableRegistry::get('EntityVersions')->find()
                ->select(['EntityVersions.id', 'EntityVersions.foreign_model'])
                ->where([
                    'EntityVersions.changed_by_model' => 'Users',
                    'EntityVersions.changed_by_id' => (int)$session->user_id,
                    'EntityVersions.changed_at >=' => self::_utc($session->started_at),
                    'EntityVersions.changed_at <=' => self::_utc($end),
                ])
                ->all();
        } catch (Throwable $throwable) {
            Log::write('warning', 'Versions of support session ' . $session->id . ' not read: ' . $throwable->getMessage());

            return [];
        }
        $counts = [];
        foreach ($rows as $row) {
            $model = (string)$row->foreign_model;
            $counts[$model] = ($counts[$model] ?? 0) + 1;
        }
        arsort($counts);

        return $counts;
    }

/**
 * A stored or given time as a UTC string.
 *
 * @param mixed $value Time, or a UTC string.
 * @return string Y-m-d H:i:s.
 */
    protected static function _utc($value): string {
        if ($value instanceof DateTimeInterface) {
            return (new Time($value->getTimestamp()))->timezone('UTC')->format('Y-m-d H:i:s');
        }

        return (string)$value;
    }

/**
 * A short text, trimmed and cut, or null when empty.
 *
 * @param mixed $value Value.
 * @param int $length Most characters.
 * @return string|null Text.
 */
    protected static function _text($value, int $length): ?string {
        $text = trim((string)$value);

        return $text === '' ? null : mb_substr($text, 0, $length);
    }

}
