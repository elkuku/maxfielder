<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\MobileExportBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class MobileExportBuilderFramesTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/maxfielder_frames_test_'.uniqid();
        mkdir($this->tempDir);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->tempDir);
    }

    public function testLoadFramesReadsGifAndPngFramesInOrder(): void
    {
        file_put_contents($this->tempDir.'/frame_00001.png', 'png');
        file_put_contents($this->tempDir.'/frame_00000.gif', 'gif');
        file_put_contents($this->tempDir.'/other.png', 'x');

        $frames = new MobileExportBuilder()->loadFrames($this->tempDir);

        $this->assertSame(
            [
                'frame_00000.gif' => 'data:image/gif;base64,'.base64_encode('gif'),
                'frame_00001.png' => 'data:image/png;base64,'.base64_encode('png'),
            ],
            $frames,
        );
    }
}
