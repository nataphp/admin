<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Model\Entity;

use DateTimeInterface;
use Nata\I18n\Time;
use Nata\ORM\Entity;

/**
 * One line of the platform's record (platform_events).
 */
class PlatformEvent extends Entity {

/**
 * Time zone of the labels.
 */
    const TIMEZONE = 'Europe/Lisbon';

/**
 * When it happened, for display: "26/11/2026 10:42".
 *
 * @param mixed $value Raw value (unused, virtual property).
 * @return string Date and time in TIMEZONE.
 */
    protected function _getWhenLabel($value) {
        return $this->_local()->format('d/m/Y H:i');
    }

/**
 * Time of day it happened, for a list inside a session: "10:42".
 *
 * @param mixed $value Raw value (unused, virtual property).
 * @return string Time in TIMEZONE.
 */
    protected function _getTimeLabel($value) {
        return $this->_local()->format('H:i');
    }

/**
 * The stored UTC creation time, in TIMEZONE.
 *
 * @return \Nata\I18n\Time Time.
 */
    protected function _local(): Time {
        $created = $this->get('created');
        $time = $created instanceof DateTimeInterface
            ? new Time($created->format('Y-m-d H:i:s'), $created->getTimezone())
            : new Time((string)$created, 'UTC');

        return $time->timezone(static::TIMEZONE);
    }

}
