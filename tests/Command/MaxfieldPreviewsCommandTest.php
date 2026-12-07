<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Factory\MaxfieldFactory;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class MaxfieldPreviewsCommandTest extends KernelTestCase
{
    use ResetDatabase;
    use Factories;

    private const string PLAN = 'test-previews-command-plan';

    private string $planDir;

    protected function setUp(): void
    {
        $this->planDir = dirname(__DIR__, 2).'/public/maxfields/'.self::PLAN;
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->planDir.'/portals.txt', "Alpha; ?ll=48.0,11.0&z=1&pll=48.0,11.0\nBeta; ?ll=48.01,11.0&z=1&pll=48.01,11.0\n");
        $filesystem->dumpFile(
            $this->planDir.'/agent_assignments.csv',
            "LinkNum, Agent, OriginNum, OriginName, DestinationNum, DestinationName\n1, 1, 0, Alpha, 1, Beta\n"
        );
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->planDir);
        parent::tearDown();
    }

    public function testCreatesMissingPreviewsAndReportsPlansWithoutData(): void
    {
        MaxfieldFactory::createOne(['name' => 'With data', 'path' => self::PLAN]);
        MaxfieldFactory::createOne(['name' => 'Without data', 'path' => 'nonexistent-path-xyz']);

        $tester = $this->runPreviews([]);

        $tester->assertCommandIsSuccessful();
        $this->assertFileExists($this->planDir.'/preview-light.svg');
        $this->assertFileExists($this->planDir.'/preview-dark.svg');
        $this->assertStringContainsString('Without data', $tester->getDisplay());
        $this->assertStringContainsString('Created 1 previews, kept 0', $tester->getDisplay());

        // A second run keeps them, --force draws them again.
        $this->assertStringContainsString('Created 0 previews, kept 1', $this->runPreviews([])->getDisplay());
        $this->assertStringContainsString('Created 1 previews, kept 0', $this->runPreviews(['--force' => true])->getDisplay());
    }

    /**
     * @param array<string, bool> $input
     */
    private function runPreviews(array $input): CommandTester
    {
        $tester = new CommandTester(new Application(self::bootKernel())->find('app:maxfield:previews'));
        $tester->execute($input);

        return $tester;
    }
}
