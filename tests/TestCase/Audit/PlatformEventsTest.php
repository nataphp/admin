<?php
/**
 * PlatformAdmin plugin (NataPHP).
 *
 * @package PlatformAdmin
 */

namespace PlatformAdmin\Test\TestCase\Audit;

use Nata\ORM\Entity;
use PHPUnit\Framework\TestCase;
use PlatformAdmin\Audit\PlatformEvents;

/**
 * The record without a database: what is never recorded, and the labels.
 * Writing and reading are covered by each app's tests, with its tables.
 */
class PlatformEventsTest extends TestCase {

/**
 * A request that changes nothing is not recorded (and the database is not
 * touched).
 *
 * @return void
 */
    public function testReadingRequestsAreNotRecorded(): void {
        $events = new PlatformEvents();
        $session = new Entity(['id' => 5, 'organization_id' => 7, 'user_id' => 3]);
        $operator = new Entity(['id' => 3, 'name' => 'Operador']);

        foreach (['GET', 'HEAD', 'OPTIONS', 'get'] as $method) {
            $this->assertFalse($events->recordRequest($session, $operator, new Entity(['id' => 7, 'name' => 'Salão']), $method, '/gestao/clientes?q=Maria'), $method);
        }
    }

/**
 * Every event of the package has a label; an unknown one shows as itself.
 *
 * @return void
 */
    public function testLabels(): void {
        $events = new PlatformEvents();
        foreach ([PlatformEvents::TENANT_CREATED, PlatformEvents::SUPPORT_STARTED, PlatformEvents::SUPPORT_REQUEST, PlatformEvents::USER_INVITED] as $event) {
            $this->assertNotSame($event, $events->label($event));
        }
        $this->assertSame('plan.changed', $events->label('plan.changed'));
    }

/**
 * What a support session saved, for reading: named tables add up, an
 * unnamed one shows as itself.
 *
 * @return void
 */
    public function testVersionLabels(): void {
        $labels = (new PlatformEvents())->versionLabels(
            ['Services' => 2, 'TechnicalRecords' => 1, 'TechnicalRecordMixes' => 3, 'Gadgets' => 1],
            ['Services' => 'Serviços', 'TechnicalRecords' => 'Fichas técnicas', 'TechnicalRecordMixes' => 'Fichas técnicas']
        );

        $this->assertSame(['Serviços: 2', 'Fichas técnicas: 4', 'Gadgets: 1'], $labels);
        $this->assertSame([], (new PlatformEvents())->versionLabels([], []));
    }

}
