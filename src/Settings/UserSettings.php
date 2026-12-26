<?php

declare(strict_types=1);

namespace App\Settings;

use App\Enum\MapBoxProfilesEnum;
use App\Enum\MapBoxStylesEnum;
use App\Enum\MapProvidersEnum;
use App\Enum\MaxfieldEngineEnum;

class UserSettings
{
    public string $agentName = '';

    public float $lat = 0;

    public float $lon = 0;

    public int $zoom = 0;

    public MapBoxStylesEnum $defaultStyle = MapBoxStylesEnum::Standard;

    public MapBoxProfilesEnum $defaultProfile = MapBoxProfilesEnum::Driving;

    public ?string $mapboxApiKey = '';

    // SamDev only: Leaflet or Mapbox for the plan, play and admin maps.
    public MapProvidersEnum $mapProvider = MapProvidersEnum::mapbox;

    public MaxfieldEngineEnum $maxfieldEngine = MaxfieldEngineEnum::docker;

    public string $dockerContainer = '';
}
