<?php

declare(strict_types=1);

namespace App\Tests\Leaflet;

use App\Entity\User;
use App\Enum\MapProvidersEnum;
use App\Settings\UserSettings;
use PHPUnit\Framework\TestCase;

/**
 * SamDev only: the map provider setting that master removed in 2ee32d8.
 */
final class MapProviderSettingTest extends TestCase
{
    public function testEnumValues(): void
    {
        $this->assertSame(['leaflet' => 'leaflet', 'mapbox' => 'mapbox'], MapProvidersEnum::forSelect());
    }

    public function testDefaultIsMapbox(): void
    {
        $this->assertSame(MapProvidersEnum::mapbox, new UserSettings()->mapProvider);
        $this->assertSame(MapProvidersEnum::mapbox, new User()->getUserParams()->mapProvider);
    }

    public function testUserParamSelectsLeaflet(): void
    {
        $user = new User()->setParams(['mapProvider' => 'leaflet']);

        $this->assertSame(MapProvidersEnum::leaflet, $user->getUserParams()->mapProvider);
    }

    public function testInvalidUserParamFallsBackToMapbox(): void
    {
        $user = new User()->setParams(['mapProvider' => 'google']);

        $this->assertSame(MapProvidersEnum::mapbox, $user->getUserParams()->mapProvider);
    }
}
