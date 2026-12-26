<?php

declare(strict_types=1);

namespace App\Tests\Leaflet;

use App\Entity\User;
use App\Enum\MapProvidersEnum;
use App\Enum\UserRole;
use App\Factory\UserFactory;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * SamDev only: choosing Leaflet in the profile.
 */
final class ProfileMapProviderTest extends WebTestCase
{
    use ResetDatabase;
    use Factories;

    public function testProfileShowsMapProviderField(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::createOne(['role' => UserRole::AGENT]));

        $client->request(Request::METHOD_GET, '/profile');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('select[name="profile_form[mapProvider]"] option[value="leaflet"]');
        self::assertSelectorExists('select[name="profile_form[mapProvider]"] option[value="mapbox"]');
    }

    public function testProfileSubmitStoresLeaflet(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $client->loginUser($user);

        $crawler = $client->request(Request::METHOD_GET, '/profile');
        $token = $crawler->filter('[name="profile_form[_token]"]')->attr('value');

        $client->request(Request::METHOD_POST, '/profile', [
            'profile_form' => [
                '_token' => $token,
                'agentName' => 'TestAgent',
                'lat' => '48',
                'lon' => '11',
                'zoom' => '10',
                'mapboxApiKey' => '',
                'defaultStyle' => 'mapbox/standard',
                'defaultProfile' => 'mapbox/driving',
                'mapProvider' => 'leaflet',
                'maxfieldEngine' => 'php',
                'dockerContainer' => '',
            ],
        ]);

        self::assertResponseRedirects('/');

        // Read it back from the database, not from the identity map.
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->clear();

        $repository = self::getContainer()->get(UserRepository::class);
        $this->assertInstanceOf(UserRepository::class, $repository);
        $stored = $repository->find($user->getId());
        $this->assertInstanceOf(User::class, $stored);
        $this->assertSame(MapProvidersEnum::leaflet, $stored->getUserParams()->mapProvider);
    }
}
