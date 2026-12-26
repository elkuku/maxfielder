<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\User;
use App\Enum\MaxfieldEngineEnum;
use App\Service\UserSettingsProvider;
use PHPUnit\Framework\TestCase;

final class UserSettingsProviderTest extends TestCase
{
    public function testUsersWithoutAnEngineGetTheServerDefault(): void
    {
        $provider = new UserSettingsProvider('python');

        $this->assertSame(MaxfieldEngineEnum::python, $provider->forUser(new User())->maxfieldEngine);
        $this->assertSame(MaxfieldEngineEnum::python, $provider->forUser(null)->maxfieldEngine);
    }

    public function testAPickedEngineWins(): void
    {
        $user = new User()->setParams(['maxfieldEngine' => 'php']);

        $this->assertSame(MaxfieldEngineEnum::php, new UserSettingsProvider('python')->forUser($user)->maxfieldEngine);
    }

    public function testAnUnknownDefaultFallsBackToDocker(): void
    {
        $this->assertSame(MaxfieldEngineEnum::docker, new UserSettingsProvider('nonsense')->getDefaultEngine());
    }
}
