<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Support;

/**
 * For the app's user entity: marks the copy of a platform operator acting as
 * the owner of another tenant (SupportAccess::actingUser()). The copy has the
 * operator's id with another tenant and role, so saving it would move the
 * operator's own account there (acertev, 2026-11-25: a photo uploaded in a
 * support session saved it in cascade). SupportCopyGuard::refuse() in the
 * users table's beforeSave() refuses it.
 *
 * A plain PHP property, not a field: never saved, never in toArray().
 */
trait SupportCopy {

/**
 * Whether this entity is the support copy of an operator.
 *
 * @var bool
 */
    protected bool $_supportCopy = false;

/**
 * Mark this entity as the support copy of an operator (never to be saved).
 *
 * @return void
 */
    public function markSupportCopy(): void {
        $this->_supportCopy = true;
    }

/**
 * Whether this entity is the support copy of an operator.
 *
 * @return bool True for the copy.
 */
    public function isSupportCopy(): bool {
        return $this->_supportCopy;
    }

}
