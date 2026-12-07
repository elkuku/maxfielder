<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\MaxfieldEngineEnum;
use App\Service\MaxFieldGenerator;
use App\Type\MaxfieldOptions;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

final class MaxFieldGeneratorCommandTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/maxfielder_cmd_test_'.uniqid();
        mkdir($this->tempDir.'/public/maxfields', 0o777, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->tempDir);
    }

    /**
     * @param array<string, bool|int> $options
     *
     * @return list<string>
     */
    private function buildCommand(
        MaxFieldGenerator $generator,
        string $projectRoot,
        string $fileName,
        int $players,
        array $options,
        MaxfieldEngineEnum $engine = MaxfieldEngineEnum::python,
        string $dockerContainer = '',
    ): array {
        $method = new ReflectionMethod(MaxFieldGenerator::class, 'buildCommand');

        $runOptions = MaxfieldOptions::fromArray($options + [
            'players_num' => $players,
            'engine' => $engine->value,
            'docker_container' => $dockerContainer,
        ]);

        $command = $method->invoke($generator, $projectRoot, $fileName, $runOptions);

        $this->assertIsList($command);
        $this->assertContainsOnlyString($command);

        return $command;
    }

    /** @return array<string, bool> */
    private function defaultOptions(): array
    {
        return ['skip_plots' => false, 'skip_step_plots' => false];
    }

    private function makeGenerator(int $version = 4): MaxFieldGenerator
    {
        return new MaxFieldGenerator(
            $this->tempDir,
            '/usr/bin/maxfield',
            $version,
            'https://intel.ingress.com/intel',
        );
    }

    public function testBuildCommandUsesPhpMaxfieldWhenEnabled(): void
    {
        $gen = $this->makeGenerator();
        $cmd = $this->buildCommand($gen, '/tmp/project', '/tmp/project/portals.txt', 2, $this->defaultOptions(), MaxfieldEngineEnum::php);

        $this->assertSame('sh', $cmd[0]);
        $this->assertStringContainsString('maxfield:plan', $cmd[2]);
        $this->assertStringContainsString('--num-agents', $cmd[2]);
    }

    public function testBuildCommandUsesDockerWhenEngineIsDocker(): void
    {
        $gen = $this->makeGenerator();
        $cmd = $this->buildCommand($gen, '/tmp/project', '/tmp/project/portals.txt', 3, $this->defaultOptions(), MaxfieldEngineEnum::docker, 'my-container');

        $this->assertStringContainsString('docker', $cmd[2]);
        $this->assertStringContainsString('my-container', $cmd[2]);
        $this->assertStringContainsString('--num_agents', $cmd[2]);
    }

    public function testBuildCommandUsesPythonForVersion3(): void
    {
        $gen = $this->makeGenerator(version: 3);
        $cmd = $this->buildCommand($gen, '/tmp/project', '/tmp/project/portals.txt', 1, $this->defaultOptions());

        $this->assertStringContainsString('python', $cmd[2]);
        $this->assertStringContainsString('-n', $cmd[2]);
    }

    public function testBuildCommandUsesMaxfieldExecForVersion4(): void
    {
        $gen = $this->makeGenerator(version: 4);
        $cmd = $this->buildCommand($gen, '/tmp/project', '/tmp/project/portals.txt', 1, $this->defaultOptions());

        $this->assertStringContainsString('maxfield', $cmd[2]);
        $this->assertStringContainsString('--num_agents', $cmd[2]);
    }

    public function testBuildCommandNeverPassesGoogleFlags(): void
    {
        // maxfield dropped the Google Maps flags (it uses OpenStreetMap now)
        foreach ([MaxfieldEngineEnum::python, MaxfieldEngineEnum::docker] as $engine) {
            $cmd = $this->buildCommand($this->makeGenerator(), '/tmp/project', '/tmp/project/portals.txt', 1, $this->defaultOptions(), $engine, 'img');

            $this->assertStringNotContainsString('google_api', $cmd[2]);
        }
    }

    public function testBuildCommandAppendsSkipPlots(): void
    {
        $gen = $this->makeGenerator();
        $cmd = $this->buildCommand($gen, '/tmp/project', '/tmp/project/portals.txt', 1, ['skip_plots' => true, 'skip_step_plots' => false]);

        $this->assertStringContainsString('skip_plots', $cmd[2]);
    }

    public function testBuildCommandAppendsSkipStepPlots(): void
    {
        $gen = $this->makeGenerator();
        $cmd = $this->buildCommand($gen, '/tmp/project', '/tmp/project/portals.txt', 1, ['skip_plots' => false, 'skip_step_plots' => true]);

        $this->assertStringContainsString('skip_step_plots', $cmd[2]);
    }

    public function testBuildCommandAppendsSkipMapBackground(): void
    {
        $options = ['skip_plots' => false, 'skip_step_plots' => false, 'skip_map_background' => true];

        foreach ([MaxfieldEngineEnum::python, MaxfieldEngineEnum::docker] as $engine) {
            $cmd = $this->buildCommand($this->makeGenerator(), '/tmp/project', '/tmp/project/portals.txt', 1, $options, $engine, 'img');

            $this->assertStringContainsString('--skip_map_background', $cmd[2]);
        }
    }

    public function testBuildCommandOmitsSkipMapBackgroundByDefault(): void
    {
        $cmd = $this->buildCommand($this->makeGenerator(), '/tmp/project', '/tmp/project/portals.txt', 1, $this->defaultOptions());

        $this->assertStringNotContainsString('skip_map_background', $cmd[2]);
    }

    public function testBuildCommandOmitsSkipMapBackgroundForLegacyVersion(): void
    {
        $options = ['skip_plots' => false, 'skip_step_plots' => false, 'skip_map_background' => true];
        $cmd = $this->buildCommand($this->makeGenerator(version: 3), '/tmp/project', '/tmp/project/portals.txt', 1, $options);

        $this->assertStringNotContainsString('skip_map_background', $cmd[2]);
    }

    public function testBuildCommandPhpEngineIgnoresSkipMapBackground(): void
    {
        $options = ['skip_plots' => false, 'skip_step_plots' => false, 'skip_map_background' => true];
        $cmd = $this->buildCommand($this->makeGenerator(), '/tmp/project', '/tmp/project/portals.txt', 1, $options, MaxfieldEngineEnum::php);

        $this->assertStringNotContainsString('map_background', $cmd[2]);
    }

    public function testBuildCommandAppendsWalkLess(): void
    {
        $options = ['skip_plots' => false, 'skip_step_plots' => false, 'walk_less' => true];

        foreach ([MaxfieldEngineEnum::python, MaxfieldEngineEnum::docker] as $engine) {
            $cmd = $this->buildCommand($this->makeGenerator(), '/tmp/project', '/tmp/project/portals.txt', 1, $options, $engine, 'img');

            $this->assertStringContainsString("'--walk_less'", $cmd[2]);
        }
    }

    public function testBuildCommandOmitsWalkLessByDefault(): void
    {
        $cmd = $this->buildCommand($this->makeGenerator(), '/tmp/project', '/tmp/project/portals.txt', 1, $this->defaultOptions());

        $this->assertStringNotContainsString('walk_less', $cmd[2]);
    }

    public function testBuildCommandOmitsWalkLessForLegacyVersionAndPhpEngine(): void
    {
        $options = ['skip_plots' => false, 'skip_step_plots' => false, 'walk_less' => true];

        $legacy = $this->buildCommand($this->makeGenerator(version: 3), '/tmp/project', '/tmp/project/portals.txt', 1, $options);
        $this->assertStringNotContainsString('walk_less', $legacy[2]);

        $php = $this->buildCommand($this->makeGenerator(), '/tmp/project', '/tmp/project/portals.txt', 1, $options, MaxfieldEngineEnum::php);
        $this->assertStringNotContainsString('walk_less', $php[2]);
    }

    public function testBuildCommandTriesHundredFieldPlans(): void
    {
        foreach ([MaxfieldEngineEnum::python, MaxfieldEngineEnum::docker] as $engine) {
            $cmd = $this->buildCommand($this->makeGenerator(), '/tmp/project', '/tmp/project/portals.txt', 1, $this->defaultOptions(), $engine, 'img');

            $this->assertStringContainsString("'--num_field_iterations' '100'", $cmd[2]);
        }
    }

    public function testBuildCommandUsesTheGivenFieldIterations(): void
    {
        $cmd = $this->buildCommand($this->makeGenerator(), '/tmp/project', '/tmp/project/portals.txt', 1, ['field_iterations' => 250]);

        $this->assertStringContainsString("'--num_field_iterations' '250'", $cmd[2]);
    }

    public function testGenerateSavesTheOptions(): void
    {
        $gen = $this->makeGenerator();
        $options = new MaxfieldOptions(
            playersNum: 3,
            engine: MaxfieldEngineEnum::docker,
            walkLess: true,
            fieldIterations: 50,
            dockerContainer: 'maxfield:latest',
        );

        $gen->generate('saved-options', "Portal A; https://intel.ingress.com/intel?pll=1.0,2.0\n", [], $options);

        $this->assertFileExists($this->tempDir.'/public/maxfields/saved-options/options.json');
        $this->assertEquals($options, $gen->readOptions('saved-options'));
    }

    public function testReadOptionsIsNullWithoutOptionsOrCommand(): void
    {
        mkdir($this->tempDir.'/public/maxfields/empty-plan');

        $this->assertNull($this->makeGenerator()->readOptions('empty-plan'));
    }

    public function testReadOptionsFallsBackToTheCommand(): void
    {
        $gen = $this->makeGenerator();
        $dir = $this->tempDir.'/public/maxfields/old-plan';
        mkdir($dir);

        file_put_contents($dir.'/command.txt', "sh -c '/usr/bin/maxfield' '/x/portals.txt' '--num_agents' '2' '--walk_less' '--verbose'");
        $options = $gen->readOptions('old-plan');

        $this->assertInstanceOf(MaxfieldOptions::class, $options);
        $this->assertSame(2, $options->playersNum);
        $this->assertSame(MaxfieldEngineEnum::python, $options->engine);
        $this->assertTrue($options->walkLess);
    }

    public function testGenerateVariantKeepsOrderWithoutShuffleAndRemembersTheOriginal(): void
    {
        $gen = $this->makeGenerator();
        $portals = '';
        $map = [];
        foreach (range(0, 19) as $i) {
            $portals .= sprintf("Portal %d; https://intel.ingress.com/intel?pll=1.%d,2.0\n", $i, $i);
            $map[] = [$i, $i + 100, 'guid-'.$i, 'Portal '.$i];
        }

        $gen->generate('orig', $portals, $map, new MaxfieldOptions());

        $name = $gen->generateVariant('orig', new MaxfieldOptions(playersNum: 2, walkLess: true), shufflePortals: false);

        $this->assertSame('orig-v1', $name);
        $root = $this->tempDir.'/public/maxfields/';
        $this->assertSame(trim($portals), file_get_contents($root.'orig-v1/portals.txt'));
        $this->assertSame(file_get_contents($root.'orig/portals_id_map.csv'), file_get_contents($root.'orig-v1/portals_id_map.csv'));

        $saved = json_decode((string) file_get_contents($root.'orig-v1/options.json'), true);
        $this->assertIsArray($saved);
        $this->assertSame('orig', $saved['rerun_of']);
        $this->assertSame(2, $saved['players_num']);
        $this->assertTrue($saved['walk_less']);
    }

    public function testGenerateVariantShufflesPortalsAndTheirMapTogether(): void
    {
        $gen = $this->makeGenerator();
        $portals = '';
        $map = [];
        foreach (range(0, 19) as $i) {
            $portals .= sprintf("Portal %d; https://intel.ingress.com/intel?pll=1.%d,2.0\n", $i, $i);
            $map[] = [$i, $i + 100, 'guid-'.$i, 'Portal '.$i];
        }

        $gen->generate('orig', $portals, $map, new MaxfieldOptions());
        $gen->generateVariant('orig', new MaxfieldOptions());

        $root = $this->tempDir.'/public/maxfields/orig-v1/';
        $lines = explode("\n", (string) file_get_contents($root.'portals.txt'));
        $csv = file($root.'portals_id_map.csv', FILE_IGNORE_NEW_LINES);
        $this->assertIsArray($csv);
        $this->assertCount(20, $lines);

        foreach ($lines as $i => $line) {
            $row = str_getcsv($csv[$i], ',', '"', '\\');
            $this->assertStringStartsWith($row[3].';', $line);
        }
    }

    public function testBuildCommandAsksForSmallPlotsAndOneFramePerLink(): void
    {
        foreach ([MaxfieldEngineEnum::python, MaxfieldEngineEnum::docker] as $engine) {
            $cmd = $this->buildCommand($this->makeGenerator(), '/tmp/project', '/tmp/project/portals.txt', 1, $this->defaultOptions(), $engine, 'img');

            $this->assertStringContainsString("'--plot_dpi' '80' '--frame_per_link'", $cmd[2]);
        }

        $legacy = $this->buildCommand($this->makeGenerator(version: 3), '/tmp/project', '/tmp/project/portals.txt', 1, $this->defaultOptions());
        $this->assertStringNotContainsString('plot_dpi', $legacy[2]);
    }

    public function testBuildCommandRedirectsOutputToLogFile(): void
    {
        $gen = $this->makeGenerator();
        $cmd = $this->buildCommand($gen, '/tmp/project', '/tmp/project/portals.txt', 1, $this->defaultOptions());

        $this->assertStringContainsString('log.txt', $cmd[2]);
        $this->assertStringContainsString('2>&1', $cmd[2]);
    }

    public function testRunSurvivesTheEndOfTheRequestAndRecordsItsPid(): void
    {
        $projectRoot = $this->tempDir.'/run';
        mkdir($projectRoot);

        // Stand-in for maxfield-plan: takes a moment, writes its own PID
        $fakeExec = $this->tempDir.'/fake-maxfield';
        file_put_contents($fakeExec, "#!/bin/sh\nsleep 1\necho \$\$ > \"\$(dirname \"\$1\")/own_pid.txt\"\necho done\n");
        chmod($fakeExec, 0o755);

        $gen = new MaxFieldGenerator($this->tempDir, $fakeExec, 4, 'https://intel.ingress.com/intel');
        $cmd = $this->buildCommand($gen, $projectRoot, $projectRoot.'/portals.txt', 1, $this->defaultOptions());

        // Like a web request: start, then the Process object goes away and
        // kills what it started
        $process = new Process($cmd);
        $process->start();
        usleep(200_000);
        $process->stop(0);
        unset($process);

        $deadline = microtime(true) + 10;
        while (!str_contains((string) @file_get_contents($projectRoot.'/log.txt'), 'done') && microtime(true) < $deadline) {
            usleep(100_000);
        }

        $this->assertStringContainsString('done', (string) file_get_contents($projectRoot.'/log.txt'));
        $this->assertSame(
            trim((string) file_get_contents($projectRoot.'/own_pid.txt')),
            trim((string) file_get_contents($projectRoot.'/pid.txt')),
        );
    }

    public function testGenerateReturnsAtOnceAndTheRunFinishesAfterwards(): void
    {
        // Stand-in for maxfield-plan that takes a moment
        $fakeExec = $this->tempDir.'/fake-maxfield';
        file_put_contents($fakeExec, "#!/bin/sh\nsleep 1\necho done\n");
        chmod($fakeExec, 0o755);

        $gen = new MaxFieldGenerator($this->tempDir, $fakeExec, 4, 'https://intel.ingress.com/intel');

        $start = microtime(true);
        $gen->generate('bg-run', 'portal', [], new MaxfieldOptions(engine: MaxfieldEngineEnum::python));
        $this->assertLessThan(0.9, microtime(true) - $start, 'generate() must not wait for maxfield');
        unset($gen);

        $dir = $this->tempDir.'/public/maxfields/bg-run';
        $this->assertFileExists($dir.'/pid.txt');

        $deadline = microtime(true) + 10;
        while (!str_contains((string) @file_get_contents($dir.'/log.txt'), 'done') && microtime(true) < $deadline) {
            usleep(100_000);
        }

        $this->assertStringContainsString('done', (string) file_get_contents($dir.'/log.txt'));
    }

    public function testGenerateWritesExpectedFiles(): void
    {
        $gen = $this->makeGenerator();
        $projectName = 'test-project-'.uniqid();
        $projectDir = $this->tempDir.'/public/maxfields/'.$projectName;

        $gen->generate(
            $projectName,
            "Portal A; https://intel.ingress.com/intel?pll=1.0,2.0\n",
            [[0, null, 'guid-a', 'Portal A']],
            new MaxfieldOptions(),
        );

        $this->assertFileExists($projectDir.'/portals.txt');
        $this->assertFileExists($projectDir.'/portals_id_map.csv');
        $this->assertFileExists($projectDir.'/command.txt');
        $this->assertStringContainsString('Portal A', (string) file_get_contents($projectDir.'/portals.txt'));
    }

    public function testGenerateWritesCsvMap(): void
    {
        $gen = $this->makeGenerator();
        $projectName = 'test-csv-'.uniqid();

        $gen->generate(
            $projectName,
            "Portal A; https://intel.ingress.com/intel?pll=1.0,2.0\n",
            [[0, 42, 'guid-a', 'Portal A'], [1, 43, 'guid-b', 'Portal B']],
            new MaxfieldOptions(),
        );

        $csv = file_get_contents($this->tempDir.'/public/maxfields/'.$projectName.'/portals_id_map.csv');
        $this->assertStringContainsString('guid-a', (string) $csv);
        $this->assertStringContainsString('guid-b', (string) $csv);
    }
}
