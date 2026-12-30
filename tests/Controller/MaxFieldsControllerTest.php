<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Enum\UserRole;
use App\Factory\MaxfieldFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class MaxFieldsControllerTest extends WebTestCase
{
    use ResetDatabase;
    use Factories;

    public function testStatusReturnsJsonForAuthenticatedUser(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user, 'path' => 'nonexistent-path']);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/maxfield/status/'.$maxfield->getId());

        self::assertResponseIsSuccessful();
        self::assertResponseFormatSame('json');
    }

    public function testToggleFavouriteAddsToFavourites(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user]);
        $client->loginUser($user);

        $client->request(
            Request::METHOD_GET,
            '/maxfield/toggle-favourite/'.$maxfield->getId(),
            server: ['HTTP_X-Requested-With' => 'XMLHttpRequest'],
        );

        self::assertResponseIsSuccessful();
        /** @var array<string, mixed> $data */
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('new-state', $data);
    }

    public function testDeleteRequiresOwnership(): void
    {
        $client = self::createClient();
        $owner = UserFactory::createOne();
        $other = UserFactory::createOne();
        $maxfield = MaxfieldFactory::createOne(['owner' => $owner]);
        $client->loginUser($other);

        $client->request(Request::METHOD_POST, '/maxfield/delete/'.$maxfield->getId(), server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'http://localhost']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testDeleteByOwnerRedirects(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user, 'path' => 'no-such-dir']);
        $client->loginUser($user);

        $client->request(Request::METHOD_POST, '/maxfield/delete/'.$maxfield->getId(), server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'http://localhost']);

        self::assertResponseRedirects();
    }

    public function testViewStatusRendersForAgent(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user]);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/maxfield/view-status/'.$maxfield->getId());

        self::assertResponseIsSuccessful();
    }

    public function testPlanRendersForAgent(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/maxfield/plan');

        self::assertResponseIsSuccessful();
    }

    public function testEditRequiresOwnership(): void
    {
        $client = self::createClient();
        $owner = UserFactory::createOne(['role' => UserRole::AGENT]);
        $other = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $owner]);
        $client->loginUser($other);

        $client->request(Request::METHOD_GET, '/maxfield/edit/'.$maxfield->getId());

        self::assertResponseStatusCodeSame(403);
    }

    public function testEditRendersFormForOwner(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user]);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/maxfield/edit/'.$maxfield->getId());

        self::assertResponseIsSuccessful();
    }

    public function testDeleteFilesRequiresAdmin(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $client->loginUser($user);

        $client->request(Request::METHOD_POST, '/maxfield/delete-files/some-item', server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'http://localhost']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testDeleteFilesForAdminRedirects(): void
    {
        $client = self::createClient();
        $admin = UserFactory::createOne(['role' => UserRole::ADMIN]);
        $client->loginUser($admin);

        $client->request(Request::METHOD_POST, '/maxfield/delete-files/no-such-item', server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'http://localhost']);

        self::assertResponseRedirects();
    }

    public function testClearUserDataReturnsJson(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user]);
        $client->loginUser($user);

        $client->request(
            Request::METHOD_POST,
            '/maxfield/clear-user-data/'.$maxfield->getPath(),
            server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'http://localhost'],
            content: (string) json_encode(['agentNum' => 1]),
        );

        self::assertResponseIsSuccessful();
        /** @var array<string, string> $data */
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertSame('cleared', $data['result']);
    }

    public function testSubmitUserDataCurrentPoint(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user]);
        $client->loginUser($user);

        $client->request(
            Request::METHOD_POST,
            '/maxfield/submit-user-data/'.$maxfield->getPath(),
            server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'http://localhost'],
            content: (string) json_encode(['agentNum' => 1, 'current_point' => '5']),
        );

        self::assertResponseIsSuccessful();
    }

    public function testGetUserDataReturnsEmptyArray(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user]);
        $client->loginUser($user);

        $client->request(
            Request::METHOD_POST,
            '/maxfield/get-user-data/'.$maxfield->getPath(),
            server: ['CONTENT_TYPE' => 'application/json'],
            content: (string) json_encode(['userId' => 1]),
        );

        self::assertResponseIsSuccessful();
        self::assertResponseFormatSame('json');
    }

    public function testEditSubmitsFormAndRedirects(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user, 'name' => 'Old Name']);
        $client->loginUser($user);

        $crawler = $client->request(Request::METHOD_GET, '/maxfield/edit/'.$maxfield->getId());
        $form = $crawler->filter('form')->form();
        $client->submit($form, ['maxfield_form[name]' => 'Updated Name']);

        self::assertResponseRedirects('/');
    }

    public function testEditWithPartialRendersFormPartial(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user]);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/maxfield/edit/'.$maxfield->getId(), ['partial' => '1']);

        self::assertResponseIsSuccessful();
    }

    public function testDeleteFromTheResultPageRedirectsToTheHomePage(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user, 'path' => 'no-such-dir']);
        $client->loginUser($user);

        $client->request(
            Request::METHOD_POST,
            '/maxfield/delete/'.$maxfield->getId(),
            server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'http://localhost', 'HTTP_REFERER' => 'http://localhost/maxfield/show/no-such-dir'],
        );

        self::assertResponseRedirects('/');
    }

    public function testSubmitUserDataWithFarmDone(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user]);
        $client->loginUser($user);

        $client->request(
            Request::METHOD_POST,
            '/maxfield/submit-user-data/'.$maxfield->getPath(),
            server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'http://localhost'],
            content: (string) json_encode(['agentNum' => 1, 'farm_done' => [1, 2]]),
        );

        self::assertResponseIsSuccessful();
    }

    public function testGetUserDataReturnsDataWhenExists(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user, 'userData' => [1 => ['current_point' => '5']]]);
        $client->loginUser($user);

        $client->request(
            Request::METHOD_POST,
            '/maxfield/get-user-data/'.$maxfield->getPath(),
            server: ['CONTENT_TYPE' => 'application/json'],
            content: (string) json_encode(['userId' => 1]),
        );

        self::assertResponseIsSuccessful();
        self::assertResponseFormatSame('json');
        /** @var array<string, mixed> $data */
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertSame('5', $data['current_point']);
    }

    public function testPlayUsesTheUsersOwnMapboxToken(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne([
            'role' => UserRole::AGENT,
            'params' => ['mapboxApiKey' => 'pk.own-token'],
        ]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user]);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/maxfield/play/'.$maxfield->getPath());

        self::assertResponseIsSuccessful();
        $this->assertStringContainsString('pk.own-token', (string) $client->getResponse()->getContent());
        self::assertSelectorNotExists('.mapbox-key-notice');
    }

    public function testPlayUsesTheSharedMapboxTokenAndAsksForAnOwnOne(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user]);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/maxfield/play/'.$maxfield->getPath());

        self::assertResponseIsSuccessful();
        $this->assertStringContainsString('pk.shared-test-token', (string) $client->getResponse()->getContent());
        self::assertSelectorTextContains('.mapbox-key-notice', 'shared Mapbox key');
    }

    public function testRerunFormRendersForAgent(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user, 'path' => 'nonexistent-path']);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/maxfield/rerun-form/'.$maxfield->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form[action="/maxfield/generate-variant/'.$maxfield->getId().'"]');
        self::assertInputValueSame('playersNum', '1');
    }

    public function testGenerateMaxFieldsRejectsAMissingCsrfToken(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::createOne(['role' => UserRole::AGENT]));

        $client->request(
            Request::METHOD_POST,
            '/maxfield/export',
            ['buildName' => 'Test', 'points' => '1'],
            server: ['HTTP_ORIGIN' => 'http://localhost'],
        );

        self::assertResponseRedirects('/maxfield/plan');
    }

    public function testDeleteRejectsAMissingCsrfToken(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user, 'path' => 'no-such-dir']);
        $client->loginUser($user);

        $client->request(Request::METHOD_POST, '/maxfield/delete/'.$maxfield->getId(), server: ['HTTP_ORIGIN' => 'http://localhost']);

        self::assertResponseRedirects('/');
        MaxfieldFactory::assert()->count(1);
    }

    public function testDeleteFilesRejectsAMissingCsrfToken(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::createOne(['role' => UserRole::ADMIN]));

        $client->request(Request::METHOD_POST, '/maxfield/delete-files/no-such-item', server: ['HTTP_ORIGIN' => 'http://localhost']);
        $client->followRedirect();

        self::assertSelectorTextContains('body', 'The page has expired');
    }

    public function testClearUserDataRejectsAForeignOrigin(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user]);
        $client->loginUser($user);

        $client->request(
            Request::METHOD_POST,
            '/maxfield/clear-user-data/'.$maxfield->getPath(),
            server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'https://example.com'],
            content: (string) json_encode(['agentNum' => 1]),
        );

        self::assertResponseStatusCodeSame(403);
    }
}
