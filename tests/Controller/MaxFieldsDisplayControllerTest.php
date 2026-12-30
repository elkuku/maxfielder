<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Maxfield;
use App\Enum\UserRole;
use App\Factory\MaxfieldFactory;
use App\Factory\UserFactory;
use App\Repository\MaxfieldRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Tests for MaxFieldsController routes that require maxfield files on disk.
 * Creates minimal fixture files in public/maxfields/ and cleans up after each test.
 */
final class MaxFieldsDisplayControllerTest extends WebTestCase
{
    use ResetDatabase;
    use Factories;

    private const string TEST_PATH = 'test-fixture-maxfield';

    private string $fixtureDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixtureDir = dirname(__DIR__, 2).'/public/maxfields/'.self::TEST_PATH;
        $this->createFixtureFiles();
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove([$this->fixtureDir, $this->fixtureDir.'-v1']);
        parent::tearDown();
    }

    private function createFixtureFiles(): void
    {
        $fs = new Filesystem();
        $fs->mkdir($this->fixtureDir);

        $fs->dumpFile($this->fixtureDir.'/portals_id_map.csv', "0,1,test-guid-001,\"Portal Alpha\"\n");
        $fs->dumpFile($this->fixtureDir.'/portals.txt', "Portal Alpha; https://intel.ingress.com/intel?pll=48.0,11.0\n");
        $fs->dumpFile($this->fixtureDir.'/key_preparation.csv', "KeysNeeded, KeysHave, KeysRemaining, PortalNum, PortalName\n0, 0, 0, 0, Portal Alpha\n");
        $fs->dumpFile($this->fixtureDir.'/agent_assignments.csv', "LinkNum, Agent, OriginNum, OriginName, DestinationNum, DestinationName\n");
        $fs->dumpFile($this->fixtureDir.'/agent_key_preparation.csv', "Agent, PortalNum, PortalName, KeysNeeded\n");
    }

    public function testDisplayRendersForAgent(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/maxfield/show/'.self::TEST_PATH);

        self::assertResponseIsSuccessful();
    }

    public function testDisplayShowsTheSavedOptions(): void
    {
        new Filesystem()->dumpFile(
            $this->fixtureDir.'/options.json',
            (string) json_encode(['players_num' => 3, 'engine' => 'python', 'walk_less' => true, 'field_iterations' => 250]),
        );

        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        $crawler = $client->request(Request::METHOD_GET, '/maxfield/show/'.self::TEST_PATH);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Options used');
        $this->assertSame('3', $crawler->filter('#rerun_players_num')->attr('value'));
        $this->assertSame('250', $crawler->filter('#rerun_field_iterations')->attr('value'));
        $this->assertSame('python', $crawler->filter('#rerun_engine option[selected]')->attr('value'));
        $this->assertCount(1, $crawler->filter('#rerun_walk_less[checked]'));
    }

    public function testRerunCreatesAVariantWithTheGivenOptions(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH, 'name' => 'Test']);
        $client->loginUser($user);

        $client->request(Request::METHOD_POST, '/maxfield/generate-variant/'.$maxfield->getId(), [
            '_csrf_token' => 'csrf-token',
            'playersNum' => '2',
            'engine' => 'python',
            'fieldIterations' => '50',
            'walkLess' => 'on',
        ], server: ['HTTP_ORIGIN' => 'http://localhost']);

        self::assertResponseIsSuccessful();

        $saved = json_decode((string) file_get_contents($this->fixtureDir.'-v1/options.json'), true);
        $this->assertIsArray($saved);
        $this->assertSame(2, $saved['players_num']);
        $this->assertSame('python', $saved['engine']);
        $this->assertSame(50, $saved['field_iterations']);
        $this->assertTrue($saved['walk_less']);
        $this->assertFalse($saved['skip_plots']);
        $this->assertSame(self::TEST_PATH, $saved['rerun_of']);
    }

    public function testRerunOfARerunCountsUpTheNameAndShowsWhereItCameFrom(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH, 'name' => 'Test -v3']);
        $client->loginUser($user);

        $client->request(Request::METHOD_POST, '/maxfield/generate-variant/'.$maxfield->getId(), [
            '_csrf_token' => 'csrf-token',
            'playersNum' => '1',
            'engine' => 'php',
            'walkLess' => 'on',
            'skipMapBackground' => 'on',
        ], server: ['HTTP_ORIGIN' => 'http://localhost']);

        self::assertResponseIsSuccessful();

        /** @var MaxfieldRepository $repository */
        $repository = self::getContainer()->get(MaxfieldRepository::class);
        $rerun = $repository->findOneBy(['path' => self::TEST_PATH.'-v1']);
        $this->assertInstanceOf(Maxfield::class, $rerun);
        $this->assertSame('Test -v1', $rerun->getName());

        // Walk less and skip map background are Python-only options
        $saved = json_decode((string) file_get_contents($this->fixtureDir.'-v1/options.json'), true);
        $this->assertIsArray($saved);
        $this->assertFalse($saved['walk_less']);
        $this->assertFalse($saved['skip_map_background']);

        new Filesystem()->mirror($this->fixtureDir, $this->fixtureDir.'-v1', options: ['override' => false]);
        $client->request(Request::METHOD_GET, '/maxfield/show/'.self::TEST_PATH.'-v1');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Re-run of');
    }

    public function testRerunRejectsTooManyFieldPlans(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        $client->request(Request::METHOD_POST, '/maxfield/generate-variant/'.$maxfield->getId(), [
            '_csrf_token' => 'csrf-token',
            'playersNum' => '2',
            'fieldIterations' => '5000',
        ], server: ['HTTP_ORIGIN' => 'http://localhost']);

        self::assertResponseRedirects('/maxfield/show/'.self::TEST_PATH);
        $this->assertDirectoryDoesNotExist($this->fixtureDir.'-v1');
    }

    public function testPlayRendersForAgent(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/maxfield/play/'.self::TEST_PATH);

        self::assertResponseIsSuccessful();
    }

    public function testGetDataReturnsJson(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        $client->request(Request::METHOD_GET, '/maxfield/get-data/'.self::TEST_PATH);

        self::assertResponseIsSuccessful();
        self::assertResponseFormatSame('json');
        /** @var array<string, mixed> $data */
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('jsonData', $data);
        $this->assertArrayHasKey('waypointIdMap', $data);
    }

    public function testSubmitUserDataWithKeysAddsKeyInfo(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        // portals_id_map.csv contains guid 'test-guid-001'; keys string must match
        $keys = "Name\tLink\tGUID\tCount\tCapsules\n"
            ."Portal Alpha\thttp://intel\ttest-guid-001\t3\tcapsule-1";

        $client->request(
            Request::METHOD_POST,
            '/maxfield/submit-user-data/'.self::TEST_PATH,
            server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'http://localhost'],
            content: (string) json_encode(['agentNum' => 1, 'keys' => $keys]),
        );

        self::assertResponseIsSuccessful();
        /** @var array<string, mixed> $data */
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('result', $data);
    }

    public function testSubmitUserDataWithNoMatchingKeysReturnsError(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        // Keys string with a guid that does NOT match anything in portals_id_map.csv
        $keys = "Name\tLink\tGUID\tCount\tCapsules\n"
            ."Unknown Portal\thttp://intel\tnon-matching-guid\t1\tcapsule-1";

        $client->request(
            Request::METHOD_POST,
            '/maxfield/submit-user-data/'.self::TEST_PATH,
            server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'http://localhost'],
            content: (string) json_encode(['agentNum' => 1, 'keys' => $keys]),
        );

        self::assertResponseStatusCodeSame(422);
        /** @var array<string, mixed> $data */
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertSame(
            "The export has keys for 1 portals, but none of them is in this plan. Export the portals of this plan's area.",
            $data['error'] ?? null
        );
    }

    public function testSubmitUserDataWithKExportJsonAddsKeyInfo(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        $keys = json_encode([
            ['guid' => 'test-guid-001', 'keyInfo' => ['total' => 3, 'atHand' => 1, 'capsules' => ['ABC123' => 2]]],
            ['guid' => 'somewhere-else', 'keyInfo' => ['total' => 1]],
        ]);

        $client->request(
            Request::METHOD_POST,
            '/maxfield/submit-user-data/'.self::TEST_PATH,
            server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'http://localhost'],
            content: (string) json_encode(['agentNum' => 1, 'keys' => $keys]),
        );

        self::assertResponseIsSuccessful();
        /** @var array<string, mixed> $data */
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertIsString($data['result'] ?? null);
        $this->assertStringStartsWith('Added key info for 1 of the ', $data['result']);
    }

    public function testSubmitUserDataExplainsMissingKeyData(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        $client->request(
            Request::METHOD_POST,
            '/maxfield/submit-user-data/'.self::TEST_PATH,
            server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'http://localhost'],
            content: (string) json_encode(['agentNum' => 1, 'keys' => '[{"guid": "test-guid-001", "title": "A"}]']),
        );

        self::assertResponseStatusCodeSame(422);
        /** @var array<string, mixed> $data */
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertIsString($data['error'] ?? null);
        $this->assertStringStartsWith('The export has no key data.', $data['error']);
    }

    public function testRerunRejectsAMissingCsrfToken(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        $client->request(Request::METHOD_POST, '/maxfield/generate-variant/'.$maxfield->getId(), [
            'playersNum' => '2',
            'engine' => 'php',
        ], server: ['HTTP_ORIGIN' => 'http://localhost']);

        self::assertResponseRedirects('/maxfield/show/'.self::TEST_PATH);
        $this->assertDirectoryDoesNotExist($this->fixtureDir.'-v1');
    }

    public function testSubmitUserDataRejectsAForeignOrigin(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        $client->request(
            Request::METHOD_POST,
            '/maxfield/submit-user-data/'.self::TEST_PATH,
            server: ['HTTP_X_CSRF_TOKEN' => 'csrf-token', 'HTTP_ORIGIN' => 'https://example.com'],
            content: (string) json_encode(['agentNum' => 1, 'current_point' => '5']),
        );

        self::assertResponseStatusCodeSame(403);
    }
}
