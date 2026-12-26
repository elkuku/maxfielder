<?php

declare(strict_types=1);

namespace App\Tests\Leaflet;

use App\Enum\UserRole;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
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
}
