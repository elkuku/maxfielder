<?php

declare(strict_types=1);

namespace App\Type;

use App\Enum\MaxfieldEngineEnum;

/**
 * The options a maxfield was planned with.
 *
 * Stored as options.json next to the plan output, so the plan can be run
 * again with the same options, or with edited ones.
 */
final readonly class MaxfieldOptions
{
    public const string FILE_NAME = 'options.json';

    /**
     * Random field plans maxfield 4 tries before keeping the one with the
     * shortest walk. 10 left plans with far longer walks than needed.
     */
    public const int DEFAULT_FIELD_ITERATIONS = 100;

    public const int MAX_FIELD_ITERATIONS = 1000;

    public const int MAX_AGENTS = 10;

    public function __construct(
        public int $playersNum = 1,
        public MaxfieldEngineEnum $engine = MaxfieldEngineEnum::php,
        public bool $skipPlots = false,
        public bool $skipStepPlots = false,
        public bool $skipMapBackground = false,
        public bool $walkLess = false,
        public int $fieldIterations = self::DEFAULT_FIELD_ITERATIONS,
        public string $dockerContainer = '',
        // Path of the plan this one is a re-run of
        public ?string $rerunOf = null,
    ) {
    }

    public function withDockerContainer(string $dockerContainer): self
    {
        return clone($this, ['dockerContainer' => $dockerContainer]);
    }

    /**
     * @return array{
     *     players_num: int,
     *     engine: string,
     *     skip_plots: bool,
     *     skip_step_plots: bool,
     *     skip_map_background: bool,
     *     walk_less: bool,
     *     field_iterations: int,
     *     docker_container: string,
     *     rerun_of: string|null,
     * }
     */
    public function toArray(): array
    {
        return [
            'players_num' => $this->playersNum,
            'engine' => $this->engine->value,
            'skip_plots' => $this->skipPlots,
            'skip_step_plots' => $this->skipStepPlots,
            'skip_map_background' => $this->skipMapBackground,
            'walk_less' => $this->walkLess,
            'field_iterations' => $this->fieldIterations,
            'docker_container' => $this->dockerContainer,
            'rerun_of' => $this->rerunOf,
        ];
    }

    /**
     * Unknown keys are ignored, missing or invalid ones get the default.
     *
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $bool = static fn (string $key): bool => true === ($data[$key] ?? false);
        $int = static fn (string $key, int $default): int => is_int($data[$key] ?? null) ? $data[$key] : $default;
        $engine = is_string($data['engine'] ?? null) ? MaxfieldEngineEnum::tryFrom($data['engine']) : null;
        $docker = $data['docker_container'] ?? '';
        $rerunOf = $data['rerun_of'] ?? null;

        return new self(
            playersNum: self::clamp($int('players_num', 1), 1, self::MAX_AGENTS),
            engine: $engine ?? MaxfieldEngineEnum::php,
            skipPlots: $bool('skip_plots'),
            skipStepPlots: $bool('skip_step_plots'),
            skipMapBackground: $bool('skip_map_background'),
            walkLess: $bool('walk_less'),
            fieldIterations: self::clamp(
                $int('field_iterations', self::DEFAULT_FIELD_ITERATIONS),
                1,
                self::MAX_FIELD_ITERATIONS,
            ),
            dockerContainer: is_string($docker) ? $docker : '',
            rerunOf: is_string($rerunOf) && '' !== $rerunOf ? $rerunOf : null,
        );
    }

    /**
     * Walk less and skip map background are options of the Python
     * maxfield only (also used by the Docker engine).
     */
    public static function engineHasPythonOptions(MaxfieldEngineEnum $engine): bool
    {
        return MaxfieldEngineEnum::php !== $engine;
    }

    /**
     * Best guess for plans made before options.json existed, from the
     * command line saved in command.txt.
     */
    public static function fromCommand(string $command): self
    {
        $engine = match (true) {
            str_contains($command, 'maxfield:plan') => MaxfieldEngineEnum::php,
            str_contains($command, 'docker') => MaxfieldEngineEnum::docker,
            default => MaxfieldEngineEnum::python,
        };

        $playersNum = 1;
        if (1 === preg_match("/(?:--num[_-]agents|(?<=[ '])-n)'? '?(\d+)/", $command, $matches)) {
            $playersNum = (int) $matches[1];
        }

        $iterations = self::DEFAULT_FIELD_ITERATIONS;
        if (1 === preg_match("/--num_field_iterations'? '?(\d+)/", $command, $matches)) {
            $iterations = (int) $matches[1];
        }

        $dockerContainer = '';
        if (MaxfieldEngineEnum::docker === $engine
            && 1 === preg_match("/(?<=[ '])-t'? '?([^' ]+)/", $command, $matches)) {
            $dockerContainer = $matches[1];
        }

        return new self(
            playersNum: self::clamp($playersNum, 1, self::MAX_AGENTS),
            engine: $engine,
            skipPlots: (bool) preg_match('/--skip[_-]plots/', $command),
            skipStepPlots: (bool) preg_match('/--skip[_-]step[_-]plots/', $command),
            skipMapBackground: str_contains($command, '--skip_map_background'),
            walkLess: str_contains($command, '--walk_less'),
            fieldIterations: self::clamp($iterations, 1, self::MAX_FIELD_ITERATIONS),
            dockerContainer: $dockerContainer,
        );
    }

    private static function clamp(int $value, int $min, int $max): int
    {
        return max($min, min($max, $value));
    }
}
