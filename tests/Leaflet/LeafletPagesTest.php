<?php

declare(strict_types=1);

namespace App\Tests\Leaflet;

use App\Enum\UserRole;
use App\Factory\MaxfieldFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * SamDev only: pages that switch between Leaflet and Mapbox by user map provider.
 */
final class LeafletPagesTest extends WebTestCase
{
    use ResetDatabase;
    use Factories;

    private const string TEST_PATH = 'leaflet-pages-test-fixture';

    private string $fixtureDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixtureDir = dirname(__DIR__, 2).'/public/maxfields/'.self::TEST_PATH;
        $filesystem = new Filesystem();
        $filesystem->mkdir($this->fixtureDir);
        $filesystem->dumpFile($this->fixtureDir.'/portals_id_map.csv', "0,1,test-guid-001,\"Portal Alpha\"\n");
        $filesystem->dumpFile($this->fixtureDir.'/portals.txt', "Portal Alpha; https://intel.ingress.com/intel?pll=48.0,11.0\n");
        $filesystem->dumpFile($this->fixtureDir.'/key_preparation.csv', "KeysNeeded, KeysHave, KeysRemaining, PortalNum, PortalName\n0, 0, 0, 0, Portal Alpha\n");
        $filesystem->dumpFile($this->fixtureDir.'/agent_assignments.csv', "LinkNum, Agent, OriginNum, OriginName, DestinationNum, DestinationName\n");
        $filesystem->dumpFile($this->fixtureDir.'/agent_key_preparation.csv', "Agent, PortalNum, PortalName, KeysNeeded\n");
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove([$this->fixtureDir]);
        parent::tearDown();
    }

    public function testPlanRendersLeafletForLeafletUser(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::createOne([
            'role' => UserRole::AGENT,
            'params' => ['mapProvider' => 'leaflet'],
        ]));

        $client->request(Request::METHOD_GET, '/maxfield/plan');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-controller="leaflet-plan"]');
    }

    public function testPlanRendersMapboxForDefaultUser(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::createOne(['role' => UserRole::AGENT]));

        $client->request(Request::METHOD_GET, '/maxfield/plan');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-controller="maxfield-plan"]');
    }

    public function testPlayRendersLeafletForLeafletUser(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne([
            'role' => UserRole::AGENT,
            'params' => ['mapProvider' => 'leaflet'],
        ]);
        MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/maxfield/play/'.self::TEST_PATH);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-controller="leaflet-play"]');
        self::assertSelectorExists('[data-leaflet-play-path-value="'.self::TEST_PATH.'"]');
        self::assertSelectorExists('[data-leaflet-play-json-data-value]');
        self::assertSelectorExists('[data-leaflet-play-waypoint-id-map-value]');
    }

    public function testPlayRendersMapboxForDefaultUser(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/maxfield/play/'.self::TEST_PATH);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-controller="maxfield-play"]');
    }

    public function testAdminMapEditRendersLeafletForLeafletUser(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::createOne([
            'role' => UserRole::ADMIN,
            'params' => ['mapProvider' => 'leaflet'],
        ]));

        $client->request(Request::METHOD_GET, '/map/edit');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-controller="leaflet-map-edit"]');
    }

    public function testAdminMapEditRendersMapboxForDefaultUser(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::createOne(['role' => UserRole::ADMIN]));

        $client->request(Request::METHOD_GET, '/map/edit');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-controller="map-edit"]');
    }
}
