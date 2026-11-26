<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Test\TestCase\Presence;

use Nata\I18n\Time;
use PHPUnit\Framework\TestCase;
use PlatformAdmin\Presence\Presence;

/**
 * Presence without a database: when a request writes again, online, and how
 * long ago.
 */
class PresenceTest extends TestCase {

/**
 * Written again after WRITE_MINUTES; online within ONLINE_MINUTES.
 *
 * @return void
 */
    public function testStaleAndOnline(): void {
        $now = new Time('2027-03-05 10:00:00', 'UTC');
        $presence = new Presence();

        $this->assertTrue($presence->isStale(null, $now));
        $this->assertFalse($presence->isStale('2027-03-05 09:56:00', $now));
        $this->assertTrue($presence->isStale('2027-03-05 09:55:00', $now));
        $this->assertTrue(Presence::isOnline('2027-03-05 09:56:00', $now));
        $this->assertFalse(Presence::isOnline('2027-03-05 09:55:00', $now));
        $this->assertFalse(Presence::isOnline(null, $now));
    }

/**
 * How long ago, by minutes, hours, then days in TIMEZONE.
 *
 * @return void
 */
    public function testAgo(): void {
        $now = new Time('2027-03-05 10:00:00', 'UTC');

        $this->assertSame('', Presence::ago(null, $now));
        $this->assertSame(__d('platform_admin', 'now'), Presence::ago('2027-03-05 09:59:30', $now));
        $this->assertSame(__d('platform_admin', '{0} min ago', [12]), Presence::ago('2027-03-05 09:48:00', $now));
        $this->assertSame(__d('platform_admin', '{0} h ago', [3]), Presence::ago('2027-03-05 07:00:00', $now));
        $this->assertSame(__d('platform_admin', 'yesterday'), Presence::ago('2027-03-04 08:00:00', $now));
        $this->assertSame(__d('platform_admin', '{0} days ago', [12]), Presence::ago('2027-02-21 10:00:00', $now));
    }

}
