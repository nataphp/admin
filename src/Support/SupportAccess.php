<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Support;

use DateTimeInterface;
use LogicException;
use Nata\I18n\Time;
use Nata\ORM\TableRegistry;
use PlatformAdmin\Audit\PlatformEvents;

/**
 * A platform operator entering a tenant's own area to help, as one of its
 * owners. While the tenant is being set up it is always allowed (an assisted
 * launch); once it works, only while an owner allows it
 * ({tenant}.support_access_until, for one of DURATIONS).
 *
 * A session (support_sessions, its id in the PHP session under SESSION_KEY)
 * lasts SESSION_MINUTES at most, never past the authorization, and is
 * checked again on each request (resolve()), so withdrawing the
 * authorization ends it at once. For those requests the operator acts as a
 * copy of themselves (actingUser()) that is never saved (SupportCopy).
 *
 * The app extends this class: what "open", "being set up" and "operator"
 * mean for its tenant, how the copy becomes an owner, the owners' notice
 * and the messages. TENANTS, TENANT_KEY and SESSIONS name its tables.
 */
abstract class SupportAccess {

/**
 * PHP session key of the support session (support_sessions.id).
 */
    const SESSION_KEY = 'Support.session_id';

/**
 * Longest support session, in minutes.
 */
    const SESSION_MINUTES = 60;

/**
 * How long an owner may allow the access: hours => label (pt-PT; an app in
 * another language redefines the constant).
 */
    const DURATIONS = [
        1 => '1 hora',
        3 => '3 horas',
        24 => '24 horas',
    ];

/**
 * Hours chosen by default.
 */
    const DEFAULT_HOURS = 3;

/**
 * Time zone of the labels.
 */
    const TIMEZONE = 'Europe/Lisbon';

/**
 * The tenants table (with support_access_until).
 */
    const TENANTS = 'Organizations';

/**
 * The tenant foreign key, in support_sessions and in the users table.
 */
    const TENANT_KEY = 'organization_id';

/**
 * The support sessions table.
 */
    const SESSIONS = 'SupportSessions';

/**
 * Kind of a session (support_sessions.kind): entered while the tenant was
 * being set up, without an authorization.
 */
    const KIND_SETUP = 'setup';

/**
 * Kind of a session: entered with an owner's authorization.
 */
    const KIND_CONSENTED = 'consented';

/**
 * Why a session ended before it expired (support_sessions.ended_reason):
 * the operator left.
 */
    const END_LEFT = 'left';

/**
 * Why a session ended: an owner withdrew the authorization.
 */
    const END_WITHDRAWN = 'withdrawn';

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
 * Whether the tenant works normally (not suspended nor closed).
 *
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @return bool True when open.
 */
    abstract public function isOpen($tenant): bool;

/**
 * Whether the tenant is still being set up: the access needs no
 * authorization, as part of the launch.
 *
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @return bool True before it goes live.
 */
    abstract public function isDuringSetup($tenant): bool;

/**
 * Whether the user is a platform operator.
 *
 * @param \Nata\ORM\Entity|null $user User.
 * @return bool True for an operator.
 */
    abstract public function isOperator($user): bool;

/**
 * Turn the copy (already marked and moved to the tenant) into an owner of
 * the tenant: the role, and the tenant entity the app expects on the user.
 *
 * @param \Nata\ORM\Entity $acting Copy of the operator.
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @return void
 */
    abstract protected function _actAsOwner($acting, $tenant): void;

/**
 * Tell the tenant's owners that an operator entered. None by default.
 *
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @param \Nata\ORM\Entity $session Support session.
 * @return void
 */
    protected function _notifyOwners($tenant, $session): void {
    }

/**
 * Message shown when an access is refused.
 *
 * @param string $reason One of duration, not_operator, own, closed, not_allowed.
 * @return string Message.
 */
    protected function _message(string $reason): string {
        $messages = [
            'duration' => __d('platform_admin', 'Choose for how long.'),
            'not_operator' => __d('platform_admin', 'Only the platform team can enter a tenant\'s area.'),
            'own' => __d('platform_admin', 'This is your own account: sign in normally.'),
            'closed' => __d('platform_admin', 'The account is suspended.'),
            'not_allowed' => __d('platform_admin', 'The owner has not allowed the access.'),
        ];

        return $messages[$reason] ?? $reason;
    }

/**
 * Whether an operator may enter a tenant's area now, and why, for the
 * tenant's page in the platform.
 *
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @param bool $isOwn Whether it is the operator's own tenant (never entered this way).
 * @return array{allowed: bool, status: string} State.
 */
    public function status($tenant, bool $isOwn = false): array {
        $until = $this->ownerAllowsUntil($tenant);
        if (!$this->isOpen($tenant)) {
            $status = $this->_statusMessage('closed');
        } elseif ($this->isDuringSetup($tenant)) {
            $status = $this->_statusMessage('setup');
        } elseif ($until !== null) {
            $status = $this->_statusMessage('allowed', $this->label($until));
        } else {
            $status = $this->_statusMessage('none');
        }

        return ['allowed' => !$isOwn && $this->isAllowed($tenant), 'status' => $status];
    }

/**
 * The sentence of a support state.
 *
 * @param string $state One of closed, setup, allowed, none.
 * @param string|null $until Until when the owner allows it (allowed).
 * @return string Sentence.
 */
    protected function _statusMessage(string $state, ?string $until = null): string {
        $messages = [
            'closed' => __d('platform_admin', 'Suspended: no entry.'),
            'setup' => __d('platform_admin', 'Being set up: you may enter until it works.'),
            'allowed' => __d('platform_admin', 'The owner allowed the access until {0}.', [(string)$until]),
            'none' => __d('platform_admin', 'Not allowed: an owner allows it in their settings.'),
        ];

        return $messages[$state] ?? $state;
    }

/**
 * Refuse an access.
 *
 * @param string $reason Reason (see _message()).
 * @return void
 * @throws \PlatformAdmin\Support\SupportAccessException Always (an app may throw its own).
 */
    protected function _refuse(string $reason): void {
        throw new SupportAccessException($this->_message($reason));
    }

/**
 * Whether an operator may enter the tenant's area now: open, and being set
 * up or allowed by an owner until later.
 *
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @return bool True when allowed.
 */
    public function isAllowed($tenant): bool {
        if (!$this->isOpen($tenant)) {
            return false;
        }

        return $this->isDuringSetup($tenant) || $this->ownerAllowsUntil($tenant) !== null;
    }

/**
 * End of the owner's authorization, when it is still running.
 *
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @return \Nata\I18n\Time|null End (UTC), or null when not allowed.
 */
    public function ownerAllowsUntil($tenant): ?Time {
        if (empty($tenant->support_access_until)) {
            return null;
        }
        $until = $this->_utc($tenant->support_access_until);

        return $until->getTimestamp() > $this->_now->getTimestamp() ? $until : null;
    }

/**
 * An owner allows the access for one of DURATIONS from now (it replaces a
 * running authorization).
 *
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @param int $hours Key of DURATIONS.
 * @param \Nata\ORM\Entity|null $owner The owner who allows it (recorded).
 * @return \Nata\I18n\Time End of the authorization (UTC).
 */
    public function allow($tenant, int $hours, $owner = null): Time {
        if (!isset(static::DURATIONS[$hours])) {
            $this->_refuse('duration');
        }
        $until = (clone $this->_now)->timezone('UTC')->modify('+' . $hours . ' hours');
        $tenant->support_access_until = $until->format('Y-m-d H:i:s');
        TableRegistry::get(static::TENANTS)->save($tenant, ['associated' => false]);
        $this->_events()->record(PlatformEvents::SUPPORT_ALLOWED, ['tenant' => $tenant, 'actor' => $owner, 'detail' => static::DURATIONS[$hours]]);

        return $until;
    }

/**
 * An owner withdraws the authorization: a running session ends now (while
 * the tenant is being set up the access stays, as part of the launch).
 *
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @param \Nata\ORM\Entity|null $owner The owner who withdraws it (recorded).
 * @return void
 */
    public function withdraw($tenant, $owner = null): void {
        $tenant->support_access_until = null;
        TableRegistry::get(static::TENANTS)->save($tenant, ['associated' => false]);
        $this->_events()->record(PlatformEvents::SUPPORT_WITHDRAWN, ['tenant' => $tenant, 'actor' => $owner]);
        if ($this->isDuringSetup($tenant)) {
            return;
        }
        $alias = static::SESSIONS;
        $running = TableRegistry::get($alias)->find()
            ->where([$alias . '.' . static::TENANT_KEY => (int)$tenant->id, $alias . '.ended_at IS' => null, $alias . '.expires_at >' => $this->_utcNow()])
            ->all();
        foreach ($running as $session) {
            $this->_endSession($session, static::END_WITHDRAWN, $tenant);
        }
    }

/**
 * An operator enters the tenant's area: a support session of
 * SESSION_MINUTES at most, never past the owner's authorization. The owners
 * are told (_notifyOwners()) and the start is recorded (PlatformEvents),
 * with its kind: KIND_SETUP while the tenant is being set up, otherwise
 * KIND_CONSENTED.
 *
 * @param \Nata\ORM\Entity $operator Platform operator.
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @param array $context ip: the operator's IP.
 * @return \Nata\ORM\Entity Session (its id goes in the PHP session).
 */
    public function start($operator, $tenant, array $context = []) {
        if (!$this->isOperator($operator)) {
            $this->_refuse('not_operator');
        }
        if ((int)$operator->{static::TENANT_KEY} === (int)$tenant->id) {
            $this->_refuse('own');
        }
        if (!$this->isOpen($tenant)) {
            $this->_refuse('closed');
        }
        if (!$this->isAllowed($tenant)) {
            $this->_refuse('not_allowed');
        }
        $expires = (clone $this->_now)->timezone('UTC')->modify('+' . static::SESSION_MINUTES . ' minutes');
        $ownerUntil = $this->ownerAllowsUntil($tenant);
        if (!$this->isDuringSetup($tenant) && $ownerUntil !== null && $ownerUntil->getTimestamp() < $expires->getTimestamp()) {
            $expires = $ownerUntil;
        }
        $kind = $this->isDuringSetup($tenant) ? static::KIND_SETUP : static::KIND_CONSENTED;
        $ip = isset($context['ip']) && $context['ip'] !== '' ? mb_substr((string)$context['ip'], 0, 45) : null;
        $session = TableRegistry::get(static::SESSIONS)->save([
            static::TENANT_KEY => (int)$tenant->id,
            'user_id' => (int)$operator->id,
            'operator_name' => (string)$operator->name,
            'kind' => $kind,
            'ip_address' => $ip,
            'started_at' => $this->_utcNow(),
            'expires_at' => $expires->format('Y-m-d H:i:s'),
        ]);
        $this->_events()->record(PlatformEvents::SUPPORT_STARTED, [
            'tenant' => $tenant,
            'actor' => $operator,
            'support_session_id' => (int)$session->id,
            'detail' => $kind,
            'ip' => $ip,
        ]);
        $this->_notifyOwners($tenant, $session);

        return $session;
    }

/**
 * The tenant of a running support session of this operator, checked again
 * on each request: not ended nor expired, and still allowed.
 *
 * @param \Nata\ORM\Entity $operator The signed-in platform operator.
 * @param int $sessionId support_sessions.id from the PHP session.
 * @return array{session: \Nata\ORM\Entity, organization: \Nata\ORM\Entity, tenant: \Nata\ORM\Entity}|null Running session, or null.
 */
    public function resolve($operator, int $sessionId): ?array {
        if ($sessionId <= 0 || !$this->isOperator($operator)) {
            return null;
        }
        $alias = static::SESSIONS;
        $session = TableRegistry::get($alias)->find()
            ->where([$alias . '.id' => $sessionId, $alias . '.user_id' => (int)$operator->id, $alias . '.ended_at IS' => null])
            ->first();
        if (!$session || $this->_utc($session->expires_at)->getTimestamp() <= $this->_now->getTimestamp()) {
            return null;
        }
        $tenant = TableRegistry::get(static::TENANTS)->find()
            ->where([static::TENANTS . '.id' => (int)$session->{static::TENANT_KEY}])
            ->first();
        if (!$tenant || !$this->isAllowed($tenant)) {
            return null;
        }

        // 'organization' for the apps whose tenant is one (the name they used before the package).
        return ['session' => $session, 'organization' => $tenant, 'tenant' => $tenant];
    }

/**
 * The operator leaves a support session.
 *
 * @param \Nata\ORM\Entity $operator Platform operator.
 * @param int $sessionId support_sessions.id.
 * @return int|null Tenant of the session, when there was one.
 */
    public function end($operator, int $sessionId): ?int {
        $alias = static::SESSIONS;
        $sessions = TableRegistry::get($alias);
        $session = $sessions->find()
            ->where([$alias . '.id' => $sessionId, $alias . '.user_id' => (int)$operator->id])
            ->first();
        if (!$session) {
            return null;
        }
        if (empty($session->ended_at) && $this->_utc($session->expires_at)->getTimestamp() > $this->_now->getTimestamp()) {
            $this->_endSession($session, static::END_LEFT);
        }

        return (int)$session->{static::TENANT_KEY};
    }

/**
 * End a running session now, with the reason, and record it.
 *
 * @param \Nata\ORM\Entity $session Support session.
 * @param string $reason END_LEFT or END_WITHDRAWN.
 * @param \Nata\ORM\Entity|null $tenant Tenant (for its name in the record), when at hand.
 * @return void
 */
    protected function _endSession($session, string $reason, $tenant = null): void {
        TableRegistry::get(static::SESSIONS)->updateAll(
            ['ended_at' => $this->_utcNow(), 'ended_reason' => $reason],
            ['id' => (int)$session->id]
        );
        $data = [
            'actor_id' => $session->user_id,
            'actor_name' => $session->operator_name,
            'support_session_id' => (int)$session->id,
            'detail' => $reason,
        ];
        $tenant = $tenant ?: TableRegistry::get(static::TENANTS)->find()
            ->where([static::TENANTS . '.id' => (int)$session->{static::TENANT_KEY}])
            ->first();
        if ($tenant) {
            $data['tenant'] = $tenant;
        } else {
            $data['tenant_id'] = (int)$session->{static::TENANT_KEY};
        }
        $this->_events()->record(PlatformEvents::SUPPORT_ENDED, $data);
    }

/**
 * How a session was entered, for display.
 *
 * @param \Nata\ORM\Entity $session Support session.
 * @return string Label, or '' for a session recorded before the kind was.
 */
    public function kindLabel($session): string {
        $labels = [
            static::KIND_SETUP => __d('platform_admin', 'During setup'),
            static::KIND_CONSENTED => __d('platform_admin', 'Authorized'),
        ];

        return $labels[(string)$session->kind] ?? '';
    }

/**
 * How a session ended, for display: running, the operator left, the
 * authorization was withdrawn, or it expired.
 *
 * @param \Nata\ORM\Entity $session Support session.
 * @return string Label.
 */
    public function endLabel($session): string {
        if (empty($session->ended_at)) {
            return $this->_utc($session->expires_at)->getTimestamp() > $this->_now->getTimestamp()
                ? __d('platform_admin', 'running')
                : __d('platform_admin', 'expired');
        }
        $labels = [
            static::END_LEFT => __d('platform_admin', 'left'),
            static::END_WITHDRAWN => __d('platform_admin', 'authorization withdrawn'),
        ];

        return $labels[(string)$session->ended_reason] ?? __d('platform_admin', 'ended');
    }

/**
 * The platform's record. An app with its own events returns its subclass.
 *
 * @return \PlatformAdmin\Audit\PlatformEvents Record.
 */
    protected function _events(): PlatformEvents {
        return new PlatformEvents($this->_now);
    }

/**
 * The operator as an owner of the tenant, for the requests of a support
 * session: a marked copy (SupportCopy) that is never saved, so the account
 * stays in its own tenant.
 *
 * @param \Nata\ORM\Entity $operator Platform operator.
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @return \Nata\ORM\Entity Copy of the operator.
 * @throws \LogicException When the user entity does not use SupportCopy.
 */
    public function actingUser($operator, $tenant) {
        if (!method_exists($operator, 'markSupportCopy')) {
            throw new LogicException(get_class($operator) . ' must use ' . SupportCopy::class . '.');
        }
        $acting = clone $operator;
        $acting->markSupportCopy();
        $acting->{static::TENANT_KEY} = (int)$tenant->id;
        $this->_actAsOwner($acting, $tenant);

        return $acting;
    }

/**
 * When a support session ends: when the operator left, or when it expires.
 *
 * @param \Nata\ORM\Entity $session Session.
 * @return \Nata\I18n\Time End (UTC).
 */
    public function endsAt($session): Time {
        return $this->_utc($session->ended_at ?: $session->expires_at);
    }

/**
 * The latest support sessions of a tenant, newest first.
 *
 * @param int $tenantId Tenant id.
 * @param int $limit How many.
 * @return \Nata\ORM\Entity[] Sessions.
 */
    public function recent(int $tenantId, int $limit = 10): array {
        $alias = static::SESSIONS;

        return TableRegistry::get($alias)->find()
            ->where([$alias . '.' . static::TENANT_KEY => $tenantId])
            ->order([$alias . '.started_at' => 'DESC', $alias . '.id' => 'DESC'])
            ->limit($limit)
            ->all()
            ->toArray();
    }

/**
 * A time for display after "até", in TIMEZONE: "às 16:40" today, "amanhã às
 * 16:40", or "14 out. às 16:40".
 *
 * @param \Nata\I18n\Time $moment Moment.
 * @return string Label.
 */
    public function label(Time $moment): string {
        $local = (clone $moment)->timezone(static::TIMEZONE);
        $today = (clone $this->_now)->timezone(static::TIMEZONE)->format('Y-m-d');
        $tomorrow = (clone $this->_now)->timezone(static::TIMEZONE)->modify('+1 day')->format('Y-m-d');
        if ($local->format('Y-m-d') === $today) {
            return __d('platform_admin', 'at {0}', [$local->format('H:i')]);
        }
        if ($local->format('Y-m-d') === $tomorrow) {
            return __d('platform_admin', 'tomorrow at {0}', [$local->format('H:i')]);
        }

        return __d('platform_admin', '{0} at {1}', [$local->intlFormat('d MMM'), $local->format('H:i')]);
    }

/**
 * Now in UTC, as stored.
 *
 * @return string Y-m-d H:i:s.
 */
    protected function _utcNow(): string {
        return (clone $this->_now)->timezone('UTC')->format('Y-m-d H:i:s');
    }

/**
 * A stored UTC datetime as a Time.
 *
 * @param \DateTimeInterface|string $value Stored value.
 * @return \Nata\I18n\Time Time in UTC.
 */
    protected function _utc($value): Time {
        if ($value instanceof DateTimeInterface) {
            return (new Time($value->getTimestamp()))->timezone('UTC');
        }

        return new Time((string)$value, 'UTC');
    }

}
