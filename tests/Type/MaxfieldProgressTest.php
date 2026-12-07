<?php

declare(strict_types=1);

namespace App\Tests\Type;

use App\Type\MaxfieldProgress;
use PHPUnit\Framework\TestCase;

final class MaxfieldProgressTest extends TestCase
{
    private const string HEAD = "Found 45 portals\nGenerating link map.\nFile saved to: .../link_map.png\n";

    public function testDrawingFramesShowsDoneOfTotal(): void
    {
        $progress = MaxfieldProgress::fromLog(self::HEAD."Generating step-by-step plots: 162 frames.\n", 57, 0);

        $this->assertSame('Drawing step-by-step frames', $progress->step);
        $this->assertSame(57, $progress->done);
        $this->assertSame(162, $progress->total);
    }

    public function testConvertingGifFramesShowsDoneOfTotal(): void
    {
        $log = self::HEAD."Generating step-by-step plots: 162 frames.\nFrames saved to: .../frames/\nSaving GIF: converting 162 frames.\n";
        $progress = MaxfieldProgress::fromLog($log, 162, 30);

        $this->assertSame('Saving GIF: converting frames', $progress->step);
        $this->assertSame(30, $progress->done);
        $this->assertSame(162, $progress->total);
    }

    public function testMergingGifHasNoCount(): void
    {
        $log = "Generating step-by-step plots: 162 frames.\nFrames saved to: x\nSaving GIF: converting 162 frames.\nSaving GIF: merging frames with gifsicle.\n";
        $progress = MaxfieldProgress::fromLog($log, 162, 162);

        $this->assertSame('Saving GIF: merging frames', $progress->step);
        $this->assertNull($progress->done);
        $this->assertNull($progress->total);
    }

    public function testOtherwiseTheStepIsTheLastLogLine(): void
    {
        $progress = MaxfieldProgress::fromLog(self::HEAD."\n\n", 0, 0);

        $this->assertSame('File saved to: .../link_map.png', $progress->step);
        $this->assertNull($progress->total);
    }

    public function testEmptyLog(): void
    {
        $this->assertSame('', MaxfieldProgress::fromLog('', 0, 0)->step);
    }
}
