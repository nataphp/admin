<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Test\TestCase\Health;

use Nata\I18n\Time;
use Nata\ORM\Entity;
use PHPUnit\Framework\TestCase;
use PlatformAdmin\Health\Heartbeats;

/**
 * Whether a scheduled command is a problem, without a database.
 */
class HeartbeatsTest extends TestCase {

/**
 * A failed run is always a problem; a late success only with a limit.
 *
 * @return void
 */
    public function testProblem(): void {
        $heartbeats = new Heartbeats(new Time('2027-01-04 10:11:00', 'UTC'));
        $recent = new Entity(['status' => Heartbeats::STATUS_OK, 'last_success_at' => '2027-01-04 10:05:00']);
        $late = new Entity(['status' => Heartbeats::STATUS_OK, 'last_success_at' => '2027-01-04 10:00:00']);
        $failed = new Entity(['status' => Heartbeats::STATUS_ERROR, 'last_success_at' => '2027-01-04 10:10:00']);

        $this->assertNull($heartbeats->problem($recent, 10));
        $this->assertSame(__d('platform_admin', 'no success for {0} (limit: {1})', [Heartbeats::duration(11), Heartbeats::duration(10)]), $heartbeats->problem($late, 10));
        $this->assertNull($heartbeats->problem($late, null), 'no limit: never late');
        $this->assertSame(__d('platform_admin', 'the last run failed'), $heartbeats->problem($failed, null));
        $this->assertSame(__d('platform_admin', 'never ran successfully'), $heartbeats->problem(null, 10));
        $this->assertNull($heartbeats->problem(null, null));
    }

/**
 * Durations in minutes, hours, then days.
 *
 * @return void
 */
    public function testDuration(): void {
        $this->assertSame(__d('platform_admin', '{0} min', [119]), Heartbeats::duration(119));
        $this->assertSame(__d('platform_admin', '{0} h', [26]), Heartbeats::duration(1560));
        $this->assertSame(__d('platform_admin', '{0} days', [3]), Heartbeats::duration(4630));
    }

}
