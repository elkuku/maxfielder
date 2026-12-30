<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Enum\MaxfieldEngineEnum;
use App\Settings\UserSettings;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The settings of a user, with the server's default maxfield engine (MAXFIELD_DEFAULT_ENGINE)
 * for users who did not pick one on the profile page.
 */
class UserSettingsProvider
{
    public function __construct(
        #[Autowire(env: 'MAXFIELD_DEFAULT_ENGINE')]
        private readonly string $defaultEngine = 'docker',
    ) {
    }

    public function getDefaultEngine(): MaxfieldEngineEnum
    {
        return MaxfieldEngineEnum::tryFrom($this->defaultEngine) ?? MaxfieldEngineEnum::docker;
    }

    public function forUser(?User $user): UserSettings
    {
        $settings = $user?->getUserParams() ?? new UserSettings();

        if (!$user instanceof User || null === MaxfieldEngineEnum::tryFrom($user->getParam('maxfieldEngine'))) {
            $settings->maxfieldEngine = $this->getDefaultEngine();
        }

        return $settings;
    }
}
