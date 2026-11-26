<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Model\Table;

use Nata\ORM\Table;
use PlatformAdmin\Model\Entity\PlatformEvent;

/**
 * What the platform did, and what an operator did inside a tenant during a
 * support session (platform_events). Written only by
 * PlatformAdmin\Audit\PlatformEvents. Never the contents: the event, who,
 * which tenant, a short detail and, for a request, its method and path.
 */
class PlatformEvents extends Table {

/**
 * Initialize the table.
 *
 * @param array $config The configuration for the table.
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        $this->table('platform_events');
        $this->entityClass(PlatformEvent::class);
    }

}
