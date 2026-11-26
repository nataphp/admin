<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Presence;

use DateTimeInterface;
use Nata\I18n\Time;
use Nata\ORM\TableRegistry;

/**
 * When each user was last seen: {users}.last_seen_at, the time of their last
 * request, written at most every WRITE_MINUTES (one UPDATE every few minutes
 * per person, not one per request) with updateAll(), outside the history,
 * like last_login. A person seen within ONLINE_MINUTES is online. Only the
 * platform shows it.
 *
 * Call touch() with the person's own row, before a support session swaps in
 * the operator's copy (the copy would record the operator's request as
 * theirs, and must never be saved anyway). The app skips the requests the
 * browser makes on its own (a notifications poll, a push subscription).
 */
class Presence {

/**
 * A request this long after the stored time writes it again.
 */
    const WRITE_MINUTES = 5;

/**
 * Seen this recently: online.
 */
    const ONLINE_MINUTES = 5;

/**
 * The users table.
 */
    const USERS = 'Users';

/**
 * Time zone of "ontem" and the days.
 */
    const TIMEZONE = 'Europe/Lisbon';

/**
 * Record a request of the person, when the stored time is older than
 * WRITE_MINUTES (the entity gets the new time too).
 *
 * @param \Nata\ORM\Entity $user The signed-in person (never the copy of a support session).
 * @param \Nata\I18n\Time|null $now Now (tests).
 * @return bool True when written.
 */
    public function touch($user, ?Time $now = null): bool {
        $current = (clone ($now ?? new Time('now')))->timezone('UTC');
        if (!$this->isStale($user->last_seen_at ?? null, $current)) {
            return false;
        }
        $seenAt = $current->format('Y-m-d H:i:s');
        TableRegistry::get(static::USERS)->updateAll(['last_seen_at' => $seenAt], ['id' => (int)$user->id]);
        $user->last_seen_at = $seenAt;
        $user->dirty('last_seen_at', false);

        return true;
    }

/**
 * Whether a stored time needs writing again.
 *
 * @param mixed $seenAt Stored time (UTC string, Time or null).
 * @param \Nata\I18n\Time $now Now.
 * @return bool True when missing or older than WRITE_MINUTES.
 */
    public function isStale($seenAt, Time $now): bool {
        $seenTimestamp = static::timestamp($seenAt);

        return $seenTimestamp === null || $now->getTimestamp() - $seenTimestamp >= static::WRITE_MINUTES * 60;
    }

/**
 * Whether a person seen at that time is online.
 *
 * @param mixed $seenAt Time last seen (UTC string, Time or null).
 * @param \Nata\I18n\Time|null $now Now (tests).
 * @return bool True when seen within ONLINE_MINUTES.
 */
    public static function isOnline($seenAt, ?Time $now = null): bool {
        $seenTimestamp = static::timestamp($seenAt);

        return $seenTimestamp !== null && ($now ?? new Time('now'))->getTimestamp() - $seenTimestamp < static::ONLINE_MINUTES * 60;
    }

/**
 * How long ago a moment was.
 *
 * @param mixed $seenAt UTC string, a date-time object or null.
 * @param \Nata\I18n\Time|null $now Now (tests).
 * @return string "agora", "há 5 min", "há 3 h", "ontem", "há 12 dias", or '' without a value.
 */
    public static function ago($seenAt, ?Time $now = null): string {
        $seenTimestamp = static::timestamp($seenAt);
        if ($seenTimestamp === null) {
            return '';
        }
        $current = $now ?? new Time('now');
        $seconds = $current->getTimestamp() - $seenTimestamp;
        if ($seconds < 60) {
            return __d('platform_admin', 'now');
        }
        if ($seconds < 3600) {
            return __d('platform_admin', '{0} min ago', [intdiv($seconds, 60)]);
        }
        if ($seconds < 86400) {
            return __d('platform_admin', '{0} h ago', [intdiv($seconds, 3600)]);
        }
        $seenDay = (new Time('@' . $seenTimestamp))->timezone(static::TIMEZONE)->format('Y-m-d');
        $today = (clone $current)->timezone(static::TIMEZONE)->format('Y-m-d');
        $days = (int)round(((new Time($today . ' 12:00:00', 'UTC'))->getTimestamp() - (new Time($seenDay . ' 12:00:00', 'UTC'))->getTimestamp()) / 86400);

        return $days <= 1 ? __d('platform_admin', 'yesterday') : __d('platform_admin', '{0} days ago', [$days]);
    }

/**
 * Unix time of a stored UTC time.
 *
 * @param mixed $value UTC string, a date-time object or null.
 * @return int|null Timestamp, or null when empty.
 */
    public static function timestamp($value): ?int {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof DateTimeInterface) {
            return $value->getTimestamp();
        }

        return (new Time((string)$value, 'UTC'))->getTimestamp();
    }

}
