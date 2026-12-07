<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Waypoint;
use App\Enum\UserRole;
use App\Factory\UserFactory;
use App\Factory\WaypointFactory;
use App\Repository\WaypointRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ImportControllerTest extends WebTestCase
{
    use ResetDatabase;
    use Factories;

    public function testImportRequiresAdmin(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::createOne(['role' => UserRole::USER]));

        $client->request(Request::METHOD_GET, '/import');

        self::assertResponseStatusCodeSame(403);
    }

    public function testImportPageShowsOneTextField(): void
    {
        $client = $this->createAdminClient();

        $crawler = $client->request(Request::METHOD_GET, '/import');

        self::assertResponseIsSuccessful();
        $this->assertCount(1, $crawler->filter('textarea'));
        self::assertSelectorExists('[data-controller="import"][data-import-csrf-token-value]');
    }

    public function testAnalyzeDetectsTheFormat(): void
    {
        $client = $this->createAdminClient();

        $data = $this->post($client, '/import/analyze', ['items' => [
            ['guid' => 'g', 'title' => 't', 'coordinates' => ['lat' => 1.0, 'lng' => 2.0]],
        ]]);

        self::assertResponseIsSuccessful();
        $this->assertSame(['format' => 'Multi Export (JSON)'], $data);
    }

    public function testAnalyzeRejectsUnknownData(): void
    {
        $client = $this->createAdminClient();

        $data = $this->post($client, '/import/analyze', ['items' => [['foo' => 'bar']]]);

        self::assertResponseStatusCodeSame(422);
        $this->assertStringContainsString('Unknown format', $this->readString($data, 'error'));
    }

    public function testBatchRejectsAMissingCsrfToken(): void
    {
        $client = $this->createAdminClient();

        $data = $this->post($client, '/import/batch', ['items' => [['lat' => 1, 'lng' => 2]]], false);

        self::assertResponseStatusCodeSame(422);
        $this->assertStringContainsString('expired', $this->readString($data, 'error'));
    }

    public function testBatchReportsEveryPortal(): void
    {
        $client = $this->createAdminClient();
        WaypointFactory::createOne(['lat' => 1.0, 'lon' => 1.0, 'guid' => 'known', 'name' => 'Known']);
        WaypointFactory::createOne(['lat' => 2.0, 'lon' => 2.0, 'guid' => '', 'name' => 'No GUID']);
        WaypointFactory::createOne(['lat' => 3.0, 'lon' => 3.0, 'guid' => 'other', 'name' => 'Other']);

        $data = $this->post($client, '/import/batch', [
            'offset' => 10,
            'items' => [
                ['guid' => 'new', 'title' => 'New Portal', 'lat' => 4.0, 'lng' => 4.0],
                ['guid' => 'known', 'title' => 'Known', 'lat' => 1.0, 'lng' => 1.0],
                ['guid' => 'found', 'title' => 'Found', 'lat' => 2.0, 'lng' => 2.0],
                ['guid' => 'clash', 'title' => 'Clash', 'lat' => 3.0, 'lng' => 3.0],
                ['guid' => '', 'title' => 'Broken', 'lat' => 5.0, 'lng' => 5.0],
                ['guid' => 'new-twin', 'title' => 'Twin', 'lat' => 4.0, 'lng' => 4.0],
            ],
        ]);

        self::assertResponseIsSuccessful();
        $this->assertSame('KExport', $data['format']);
        $this->assertSame(
            [[10, 'created'], [11, 'unchanged'], [12, 'guid_added'], [13, 'conflict'], [14, 'invalid'], [15, 'conflict']],
            array_map(static fn (array $result): array => [$result['index'], $result['status']], $this->results($data))
        );

        $repository = $this->getRepository();
        $this->assertInstanceOf(Waypoint::class, $repository->findOneBy(['guid' => 'new']));
        $this->assertSame('No GUID', $repository->findOneBy(['guid' => 'found'])?->getName());
        $this->assertNull($repository->findOneBy(['guid' => 'clash']));
    }

    public function testBatchWithForceUpdateUpdatesWaypoint(): void
    {
        $client = $this->createAdminClient();
        WaypointFactory::createOne(['lat' => 48.0, 'lon' => 11.0, 'guid' => 'guid-beta', 'name' => 'Old Name']);

        $data = $this->post($client, '/import/batch', [
            'forceUpdate' => true,
            'items' => [['guid' => 'guid-beta', 'title' => 'New Name', 'lat' => 48.0, 'lng' => 11.0]],
        ]);

        $result = $this->results($data)[0];
        $this->assertSame('updated', $result['status']);
        $this->assertSame('Updated, was "Old Name"', $result['message']);

        $waypoint = $this->getRepository()->findOneBy(['guid' => 'guid-beta']);
        $this->assertSame('New Name', $waypoint?->getName());
    }

    public function testBatchReportsPortalsWithoutImage(): void
    {
        $client = $this->createAdminClient();

        $data = $this->post($client, '/import/batch', [
            'importImages' => true,
            'items' => [['guid' => 'no-image-guid', 'title' => 'Plain', 'lat' => 7.0, 'lng' => 7.0, 'image' => '']],
        ]);

        $this->assertSame('none', $this->results($data)[0]['image']);
    }

    private function getRepository(): WaypointRepository
    {
        $repository = self::getContainer()->get(WaypointRepository::class);
        $this->assertInstanceOf(WaypointRepository::class, $repository);

        return $repository;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function readString(array $data, string $key): string
    {
        $this->assertIsString($data[$key] ?? null);

        return $data[$key];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<array{index: int, status: string, message: string, image: string}>
     */
    private function results(array $data): array
    {
        $this->assertIsArray($data['results'] ?? null);
        $results = [];

        foreach ($data['results'] as $result) {
            $this->assertIsArray($result);
            $this->assertIsInt($result['index'] ?? null);
            $this->assertIsString($result['status'] ?? null);
            $this->assertIsString($result['message'] ?? null);
            $this->assertIsString($result['image'] ?? null);
            $results[] = [
                'index' => $result['index'],
                'status' => $result['status'],
                'message' => $result['message'],
                'image' => $result['image'],
            ];
        }

        return $results;
    }

    private function createAdminClient(): KernelBrowser
    {
        $client = self::createClient();
        $admin = UserFactory::createOne(['role' => UserRole::ADMIN]);
        $this->assertInstanceOf(User::class, $admin);
        $client->loginUser($admin);

        return $client;
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function post(KernelBrowser $client, string $url, array $body, bool $withToken = true): array
    {
        $headers = ['CONTENT_TYPE' => 'application/json'];

        if ($withToken) {
            // Load the page first: it creates the token in the session.
            $crawler = $client->request(Request::METHOD_GET, '/import');
            $headers['HTTP_X_CSRF_TOKEN'] = (string) $crawler->filter('[data-import-csrf-token-value]')->attr('data-import-csrf-token-value');
        }

        $client->request(Request::METHOD_POST, $url, [], [], $headers, (string) json_encode($body));

        /** @var array<string, mixed> $data */
        $data = json_decode((string) $client->getResponse()->getContent(), true);

        return $data;
    }
}
