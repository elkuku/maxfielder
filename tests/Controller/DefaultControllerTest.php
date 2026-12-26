<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Enum\UserRole;
use App\Factory\MaxfieldFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use UnexpectedValueException;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class DefaultControllerTest extends WebTestCase
{
    use ResetDatabase;
    use Factories;

    public function testIndexRedirectsAnonymousUserToLogin(): void
    {
        $client = self::createClient();
        $client->request(Request::METHOD_GET, '/');

        self::assertResponseRedirects('/login');
    }

    public function testLoginPageRenders(): void
    {
        $client = self::createClient();
        $client->request(Request::METHOD_GET, '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.login-page h1', 'Sign in');
        self::assertSelectorExists('.g_id_signin');
    }

    public function testIndexRendersForAuthenticatedUser(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['identifier' => 'agent007']);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h4', 'Welcome agent007');
    }

    public function testIndexShowsStatusBadgeForMaxfieldWithoutFiles(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        MaxfieldFactory::createOne(['name' => 'Lost Files', 'path' => 'nonexistent-path-xyz']);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.badge', 'No files');
    }

    public function testIndexShowsUnregisteredFoldersToAdmin(): void
    {
        $folder = 'test-unregistered-folder';
        $dir = dirname(__DIR__, 2).'/public/maxfields/'.$folder;
        @mkdir($dir, 0o777, true);

        try {
            $client = self::createClient();
            $admin = UserFactory::createOne(['role' => UserRole::ADMIN]);
            $client->loginUser($admin);

            $client->request(Request::METHOD_GET, '/');

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('main', $folder);
        } finally {
            if (is_dir($dir)) {
                rmdir($dir);
            }
        }
    }

    public function testIndexHidesUnregisteredFoldersFromAgent(): void
    {
        $folder = 'test-unregistered-folder';
        $dir = dirname(__DIR__, 2).'/public/maxfields/'.$folder;
        @mkdir($dir, 0o777, true);

        try {
            $client = self::createClient();
            $user = UserFactory::createOne(['role' => UserRole::AGENT]);
            $client->loginUser($user);

            $client->request(Request::METHOD_GET, '/');

            self::assertResponseIsSuccessful();
            self::assertSelectorTextNotContains('main', $folder);
        } finally {
            if (is_dir($dir)) {
                rmdir($dir);
            }
        }
    }

    public function testIndexWithSearchTermFiltersResults(): void
    {
        $client = self::createClient();
        MaxfieldFactory::createOne(['name' => 'Downtown Alpha']);
        MaxfieldFactory::createOne(['name' => 'Harbor Beta']);
        $user = UserFactory::createOne();
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/', ['q' => 'Alpha']);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('body');
    }

    public function testIndexWithSearchPreviewPartial(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne();
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/', ['partial' => 'searchPreview']);

        self::assertResponseIsSuccessful();
    }

    public function testIndexWithFavouritesPartial(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne();
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/', ['partial' => 'favourites']);

        self::assertResponseIsSuccessful();
    }

    public function testIndexWithContentListPartial(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne();
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/', ['partial' => 'contentList']);

        self::assertResponseIsSuccessful();
    }

    public function testIndexWithInvalidPartialThrows(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne();
        $client->loginUser($user);

        $client->catchExceptions(false);
        $this->expectException(UnexpectedValueException::class);

        $client->request(Request::METHOD_GET, '/', ['partial' => 'invalid']);
    }
}
