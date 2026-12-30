<?php

declare(strict_types=1);

namespace App\Type;

/**
 * What a running maxfield run is doing, read from its log.
 *
 * maxfield (elkuku/maxfield) logs "Generating step-by-step plots: N frames."
 * and "Saving GIF: ..." lines, so drawing the frames and converting them for
 * the GIF can be shown as done/total. Otherwise the step is the last line of
 * the log.
 */
final readonly class MaxfieldProgress
{
    private function __construct(
        public string $step,
        public ?int $done = null,
        public ?int $total = null,
    ) {
    }

    public static function fromLog(string $log, int $framesDone, int $gifFramesDone): self
    {
        if (str_contains($log, 'Saving GIF: merging frames')) {
            return new self('Saving GIF: merging frames');
        }

        if (1 === preg_match('/Saving GIF: converting (\d+) frames\./', $log, $matches)) {
            return new self('Saving GIF: converting frames', $gifFramesDone, (int) $matches[1]);
        }

        if (1 === preg_match('/Generating step-by-step plots: (\d+) frames\./', $log, $matches)
            && !str_contains($log, 'Frames saved to')) {
            return new self('Drawing step-by-step frames', $framesDone, (int) $matches[1]);
        }

        return new self(self::lastLine($log));
    }

    private static function lastLine(string $log): string
    {
        $lines = preg_split('/\R/', trim($log));

        return false === $lines ? '' : trim((string) end($lines));
    }
}
