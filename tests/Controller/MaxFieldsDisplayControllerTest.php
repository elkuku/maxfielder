<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Enum\UserRole;
use App\Factory\MaxfieldFactory;
use App\Factory\UserFactory;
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
        self::assertSame('3', $crawler->filter('#rerun_players_num')->attr('value'));
        self::assertSame('250', $crawler->filter('#rerun_field_iterations')->attr('value'));
        self::assertSame('python', $crawler->filter('#rerun_engine option[selected]')->attr('value'));
        self::assertCount(1, $crawler->filter('#rerun_walk_less[checked]'));
    }

    public function testRerunCreatesAVariantWithTheGivenOptions(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH, 'name' => 'Test']);
        $client->loginUser($user);

        $client->request(Request::METHOD_POST, '/maxfield/generate-variant/'.$maxfield->getId(), [
            'playersNum' => '2',
            'engine' => 'python',
            'fieldIterations' => '50',
            'walkLess' => 'on',
        ]);

        self::assertResponseIsSuccessful();

        $saved = json_decode((string) file_get_contents($this->fixtureDir.'-v1/options.json'), true);
        self::assertIsArray($saved);
        self::assertSame(2, $saved['players_num']);
        self::assertSame('python', $saved['engine']);
        self::assertSame(50, $saved['field_iterations']);
        self::assertTrue($saved['walk_less']);
        self::assertFalse($saved['skip_plots']);
        self::assertSame(self::TEST_PATH, $saved['rerun_of']);
    }

    public function testRerunRejectsTooManyFieldPlans(): void
    {
        $client = self::createClient();
        $user = UserFactory::createOne(['role' => UserRole::AGENT]);
        $maxfield = MaxfieldFactory::createOne(['owner' => $user, 'path' => self::TEST_PATH]);
        $client->loginUser($user);

        $client->request(Request::METHOD_POST, '/maxfield/generate-variant/'.$maxfield->getId(), [
            'playersNum' => '2',
            'fieldIterations' => '5000',
        ]);

        self::assertResponseRedirects('/maxfield/show/'.self::TEST_PATH);
        self::assertDirectoryDoesNotExist($this->fixtureDir.'-v1');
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
            content: json_encode(['agentNum' => 1, 'keys' => $keys]) ?: '',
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
            content: json_encode(['agentNum' => 1, 'keys' => $keys]) ?: '',
        );

        self::assertResponseStatusCodeSame(404);
        /** @var array<string, mixed> $data */
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }
}
