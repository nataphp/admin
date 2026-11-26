<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Test\TestCase\Support;

use LogicException;
use Nata\I18n\Time;
use Nata\ORM\Entity;
use PHPUnit\Framework\TestCase;
use PlatformAdmin\Support\SupportAccess;
use PlatformAdmin\Support\SupportAccessException;
use PlatformAdmin\Support\SupportCopy;
use PlatformAdmin\Support\SupportCopyGuard;

/**
 * Support access without a database: when an operator may enter, the
 * operator's copy and the labels. The sessions themselves are covered by
 * each app's tests, with its tables.
 */
class SupportAccessTest extends TestCase {

/**
 * A support access for a tenant with `status` and `live_at`, like an app's.
 *
 * @param string $now Now (UTC).
 * @return \PlatformAdmin\Support\SupportAccess Support access.
 */
    protected function _access(string $now = '2027-03-05 10:00:00'): SupportAccess {
        return new class(new Time($now, 'UTC')) extends SupportAccess {

            public function isOpen($tenant): bool {
                return $tenant->status === 'active';
            }

            public function isDuringSetup($tenant): bool {
                return empty($tenant->live_at);
            }

            public function isOperator($user): bool {
                return !empty($user->is_platform_admin);
            }

            protected function _actAsOwner($acting, $tenant): void {
                $acting->role = 'owner';
            }

        };
    }

/**
 * A tenant.
 *
 * @param array $properties Properties.
 * @return \Nata\ORM\Entity Tenant.
 */
    protected function _tenant(array $properties = []): Entity {
        return new Entity($properties + ['id' => 7, 'status' => 'active', 'live_at' => '2027-01-10', 'support_access_until' => null]);
    }

/**
 * An operator, with the SupportCopy trait.
 *
 * @return \Nata\ORM\Entity Operator.
 */
    protected function _operator(): Entity {
        return new class(['id' => 3, 'organization_id' => 1, 'role' => 'staff', 'is_platform_admin' => 1]) extends Entity {
            use SupportCopy;
        };
    }

/**
 * Being set up: always allowed. Live: only while the owner's
 * authorization runs. Suspended: never.
 *
 * @return void
 */
    public function testWhenAnOperatorMayEnter(): void {
        $access = $this->_access();

        $this->assertTrue($access->isAllowed($this->_tenant(['live_at' => null])));
        $this->assertFalse($access->isAllowed($this->_tenant()));
        $this->assertTrue($access->isAllowed($this->_tenant(['support_access_until' => '2027-03-05 10:30:00'])));
        $this->assertFalse($access->isAllowed($this->_tenant(['support_access_until' => '2027-03-05 10:00:00'])), 'an authorization ending now is over');
        $this->assertFalse($access->isAllowed($this->_tenant(['live_at' => null, 'status' => 'suspended'])));
        $this->assertSame('2027-03-05 10:30:00', $access->ownerAllowsUntil($this->_tenant(['support_access_until' => '2027-03-05 10:30:00']))->format('Y-m-d H:i:s'));
    }

/**
 * The copy is marked, moved to the tenant and made an owner; the operator
 * is untouched, and the guard refuses to save the copy only.
 *
 * @return void
 */
    public function testTheCopyIsMarkedAndRefused(): void {
        $operator = $this->_operator();
        $acting = $this->_access()->actingUser($operator, $this->_tenant());

        $this->assertTrue($acting->isSupportCopy());
        $this->assertSame(7, $acting->organization_id);
        $this->assertSame('owner', $acting->role);
        $this->assertFalse($operator->isSupportCopy());
        $this->assertSame(1, $operator->organization_id);
        $this->assertSame('staff', $operator->role);

        SupportCopyGuard::refuse($operator);
        $this->expectException(LogicException::class);
        SupportCopyGuard::refuse($acting);
    }

/**
 * A user entity without SupportCopy cannot become a copy.
 *
 * @return void
 */
    public function testTheUserEntityMustUseSupportCopy(): void {
        $this->expectException(LogicException::class);
        $this->_access()->actingUser(new Entity(['id' => 3, 'organization_id' => 1]), $this->_tenant());
    }

/**
 * Refusals come before anything is saved.
 *
 * @return void
 */
    public function testRefusals(): void {
        $access = $this->_access();
        $refusals = [
            'not an operator' => fn () => $access->start(new Entity(['id' => 4, 'organization_id' => 1]), $this->_tenant(['live_at' => null])),
            'own tenant' => fn () => $access->start($this->_operator(), $this->_tenant(['id' => 1, 'live_at' => null])),
            'suspended' => fn () => $access->start($this->_operator(), $this->_tenant(['status' => 'suspended'])),
            'not allowed' => fn () => $access->start($this->_operator(), $this->_tenant()),
            'unknown duration' => fn () => $access->allow($this->_tenant(), 2),
        ];
        foreach ($refusals as $case => $refusal) {
            try {
                $refusal();
                $this->fail($case . ' was not refused');
            } catch (SupportAccessException $exception) {
                $this->assertNotSame('', $exception->getMessage(), $case);
            }
        }
    }

/**
 * How a session was entered and how it ended.
 *
 * @return void
 */
    public function testKindAndEndLabels(): void {
        $access = $this->_access('2027-03-05 10:00:00');
        $session = fn (array $properties) => new Entity($properties + ['kind' => null, 'ended_at' => null, 'ended_reason' => null, 'expires_at' => '2027-03-05 10:30:00']);

        $this->assertSame(__d('platform_admin', 'During setup'), $access->kindLabel($session(['kind' => SupportAccess::KIND_SETUP])));
        $this->assertSame(__d('platform_admin', 'Authorized'), $access->kindLabel($session(['kind' => SupportAccess::KIND_CONSENTED])));
        $this->assertSame('', $access->kindLabel($session([])), 'a session from before the kind');
        $this->assertSame(__d('platform_admin', 'running'), $access->endLabel($session([])));
        $this->assertSame(__d('platform_admin', 'expired'), $access->endLabel($session(['expires_at' => '2027-03-05 09:00:00'])));
        $this->assertSame(__d('platform_admin', 'left'), $access->endLabel($session(['ended_at' => '2027-03-05 09:40:00', 'ended_reason' => SupportAccess::END_LEFT])));
        $this->assertSame(__d('platform_admin', 'authorization withdrawn'), $access->endLabel($session(['ended_at' => '2027-03-05 09:40:00', 'ended_reason' => SupportAccess::END_WITHDRAWN])));
        $this->assertSame(__d('platform_admin', 'ended'), $access->endLabel($session(['ended_at' => '2027-03-05 09:40:00'])), 'ended before the reason was recorded');
    }

/**
 * Labels after "até": today, tomorrow or a date, in TIMEZONE.
 *
 * @return void
 */
    public function testLabel(): void {
        $access = $this->_access('2027-03-05 10:00:00');

        $this->assertSame(__d('platform_admin', 'at {0}', ['11:00']), $access->label(new Time('2027-03-05 11:00:00', 'UTC')));
        $this->assertSame(__d('platform_admin', 'tomorrow at {0}', ['09:15']), $access->label(new Time('2027-03-06 09:15:00', 'UTC')));
        $this->assertStringContainsString('09:15', $access->label(new Time('2027-03-09 09:15:00', 'UTC')));
    }

}
