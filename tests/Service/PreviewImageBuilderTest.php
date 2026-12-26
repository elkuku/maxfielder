<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\MaxFieldHelper;
use App\Service\PreviewImageBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class PreviewImageBuilderTest extends TestCase
{
    private string $tempDir;

    private PreviewImageBuilder $builder;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/maxfielder_preview_test_'.uniqid();
        mkdir($this->tempDir.'/public/maxfields', 0o777, true);

        $this->builder = new PreviewImageBuilder(new MaxFieldHelper($this->tempDir, 6), $this->tempDir);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->tempDir);
    }

    public function testBuildDrawsFieldsLinksAndPortalsForBothThemes(): void
    {
        $this->createPlan('plan', [
            'Alpha; ?ll=48.0,11.0&z=1&pll=48.0,11.0',
            'Beta; ?ll=48.01,11.0&z=1&pll=48.01,11.0',
            'Gamma; ?ll=48.0,11.01&z=1&pll=48.0,11.01',
            'Delta; ?ll=48.02,11.02&z=1&pll=48.02,11.02',
        ], [
            // A triangle 0-1-2 (one field) and a loose link 2-3.
            '1, 1, 0, Alpha, 1, Beta',
            '2, 1, 0, Alpha, 2, Gamma',
            '3, 1, 1, Beta, 2, Gamma',
            '4, 1, 2, Gamma, 3, Delta',
        ]);

        $this->assertFalse($this->builder->hasPreviews('plan'));
        $this->assertTrue($this->builder->build('plan'));
        $this->assertTrue($this->builder->hasPreviews('plan'));

        $light = (string) file_get_contents($this->tempDir.'/public/maxfields/plan/preview-light.svg');
        $this->assertStringStartsWith('<svg xmlns="http://www.w3.org/2000/svg"', $light);
        $this->assertStringContainsString('fill="#ffffff"', $light);
        $this->assertSame(1, substr_count($light, '<polygon'));
        $this->assertSame(4, substr_count($light, '<line'));
        $this->assertSame(4, substr_count($light, '<circle'));

        $dark = (string) file_get_contents($this->tempDir.'/public/maxfields/plan/preview-dark.svg');
        $this->assertStringContainsString('fill="#212529"', $dark);

        $this->assertSame(['light' => 'maxfields/plan/preview-light.svg', 'dark' => 'maxfields/plan/preview-dark.svg'], $this->builder->getWebPaths('plan'));
    }

    public function testBuildIgnoresDuplicateAndUnknownLinks(): void
    {
        $this->createPlan('plan', [
            'Alpha; ?ll=48.0,11.0&z=1&pll=48.0,11.0',
            'Beta; ?ll=48.01,11.0&z=1&pll=48.01,11.0',
        ], [
            '1, 1, 0, Alpha, 1, Beta',
            '2, 1, 1, Beta, 0, Alpha',
            '3, 1, 0, Alpha, 7, Nowhere',
        ]);

        $this->assertTrue($this->builder->build('plan'));

        $svg = (string) file_get_contents($this->tempDir.'/public/maxfields/plan/preview-light.svg');
        $this->assertSame(1, substr_count($svg, '<line'));
        $this->assertSame(0, substr_count($svg, '<polygon'));
    }

    public function testBuildFailsWithoutPlanFiles(): void
    {
        mkdir($this->tempDir.'/public/maxfields/empty');

        $this->assertFalse($this->builder->build('empty'));
        $this->assertFalse($this->builder->build('missing'));
        $this->assertFalse($this->builder->build(''));
        $this->assertNull($this->builder->getWebPaths('empty'));
    }

    public function testBuildIfMissingKeepsExistingPreviews(): void
    {
        $this->createPlan('plan', ['Alpha; ?ll=48.0,11.0&z=1&pll=48.0,11.0'], []);
        $this->assertTrue($this->builder->build('plan'));

        $file = $this->tempDir.'/public/maxfields/plan/preview-light.svg';
        file_put_contents($file, 'kept');

        $this->assertTrue($this->builder->buildIfMissing('plan'));
        $this->assertSame('kept', file_get_contents($file));
    }

    /**
     * @param string[] $portals
     * @param string[] $links
     */
    private function createPlan(string $item, array $portals, array $links): void
    {
        $dir = $this->tempDir.'/public/maxfields/'.$item;
        mkdir($dir);
        file_put_contents($dir.'/portals.txt', implode("\n", $portals)."\n");
        file_put_contents(
            $dir.'/agent_assignments.csv',
            "LinkNum, Agent, OriginNum, OriginName, DestinationNum, DestinationName\n".implode("\n", $links)."\n"
        );
    }
}
