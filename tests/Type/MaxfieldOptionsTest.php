<?php

declare(strict_types=1);

namespace App\Tests\Type;

use App\Enum\MaxfieldEngineEnum;
use App\Type\MaxfieldOptions;
use PHPUnit\Framework\TestCase;

final class MaxfieldOptionsTest extends TestCase
{
    public function testArrayRoundTrip(): void
    {
        $options = new MaxfieldOptions(
            playersNum: 4,
            engine: MaxfieldEngineEnum::docker,
            skipPlots: true,
            skipStepPlots: true,
            skipMapBackground: true,
            walkLess: true,
            fieldIterations: 300,
            dockerContainer: 'maxfield:4',
            rerunOf: 'abc-plan',
        );

        $this->assertEquals($options, MaxfieldOptions::fromArray($options->toArray()));
    }

    public function testFromArrayUsesDefaultsForMissingOrInvalidValues(): void
    {
        $options = MaxfieldOptions::fromArray([
            'players_num' => 99,
            'engine' => 'nope',
            'walk_less' => 'yes',
            'field_iterations' => 'many',
            'docker_container' => 12,
            'created' => '2026-12-07T10:00:00+00:00',
        ]);

        $this->assertSame(MaxfieldOptions::MAX_AGENTS, $options->playersNum);
        $this->assertSame(MaxfieldEngineEnum::php, $options->engine);
        $this->assertFalse($options->walkLess);
        $this->assertSame(MaxfieldOptions::DEFAULT_FIELD_ITERATIONS, $options->fieldIterations);
        $this->assertSame('', $options->dockerContainer);
    }

    public function testWithDockerContainerKeepsTheOtherOptions(): void
    {
        $options = new MaxfieldOptions(playersNum: 3, engine: MaxfieldEngineEnum::docker, walkLess: true);

        $copy = $options->withDockerContainer('maxfield');

        $this->assertSame('maxfield', $copy->dockerContainer);
        $this->assertSame('', $options->dockerContainer);
        $this->assertSame(3, $copy->playersNum);
        $this->assertSame(MaxfieldEngineEnum::docker, $copy->engine);
        $this->assertTrue($copy->walkLess);
    }

    public function testFromPhpEngineCommand(): void
    {
        $options = MaxfieldOptions::fromCommand(
            "sh -c '/usr/bin/php' '/app/bin/console' 'maxfield:plan' '/x/portals.txt' '--outdir' '/x' '--num-agents' '3' '--output-csv' '-v' '--skip-plots'"
        );

        $this->assertSame(MaxfieldEngineEnum::php, $options->engine);
        $this->assertSame(3, $options->playersNum);
        $this->assertTrue($options->skipPlots);
        $this->assertFalse($options->skipStepPlots);
    }

    public function testFromDockerCommand(): void
    {
        $options = MaxfieldOptions::fromCommand(
            "sh -c 'docker' 'run' '-v' '/x:/app/share' '-t' 'nikp3h/maxfield' '/app/share/portals.txt' '--outdir' '/app/share'"
            ." '--num_agents' '2' '--output_csv' '--num_cpus' '0' '--num_field_iterations' '100' '--max_route_solutions' '10'"
            ." '--skip_step_plots' '--walk_less' '--skip_map_background' '--verbose'"
        );

        $this->assertSame(MaxfieldEngineEnum::docker, $options->engine);
        $this->assertSame('nikp3h/maxfield', $options->dockerContainer);
        $this->assertSame(2, $options->playersNum);
        $this->assertSame(100, $options->fieldIterations);
        $this->assertFalse($options->skipPlots);
        $this->assertTrue($options->skipStepPlots);
        $this->assertTrue($options->walkLess);
        $this->assertTrue($options->skipMapBackground);
    }

    public function testFromLegacyPythonCommand(): void
    {
        $options = MaxfieldOptions::fromCommand('python /opt/maxfield.py /x/portals.txt -d /x -f output.pkl -n 5');

        $this->assertSame(MaxfieldEngineEnum::python, $options->engine);
        $this->assertSame(5, $options->playersNum);
    }
}
