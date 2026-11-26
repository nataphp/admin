<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Support;

use LogicException;

/**
 * Refuses to save the support copy of an operator (SupportCopy). Called first
 * in the beforeSave() of the app's users table.
 *
 * The copy also reaches the database through any association that holds the
 * user entity (a file's owner, a record's author): the ORM saves it in
 * cascade. Such records keep the user's id, never the entity.
 */
class SupportCopyGuard {

/**
 * Throw when the entity is a support copy.
 *
 * @param mixed $entity Entity about to be saved.
 * @return void
 * @throws \LogicException For the support copy of an operator.
 */
    public static function refuse($entity): void {
        if (is_object($entity) && method_exists($entity, 'isSupportCopy') && $entity->isSupportCopy()) {
            throw new LogicException(__d('platform_admin', 'The support copy of an operator is never saved.'));
        }
    }

}
