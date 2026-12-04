<?php

namespace Svg\Tests;

use Svg\Document;
use PHPUnit\Framework\TestCase;

class DocumentTest extends TestCase
{
    /**
     * @dataProvider viewportRelativeRootSizeProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('viewportRelativeRootSizeProvider')]
    public function test_getDimensions_with_viewport_relative_root_size(string $width, string $height, float $expectedWidth, float $expectedHeight)
    {
        $file = tempnam(sys_get_temp_dir(), 'svg');
        file_put_contents($file, sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%s" height="%s"></svg>', $width, $height));

        try {
            $document = new Document();
            $document->loadFile($file);
            $dimensions = $document->getDimensions();
        } finally {
            unlink($file);
        }

        $this->assertEquals($expectedWidth, $dimensions['width']);
        $this->assertEquals($expectedHeight, $dimensions['height']);
    }

    public static function viewportRelativeRootSizeProvider(): array
    {
        return [
            'vw/vh' => ['50vw', '50vh', 200, 150],
            'vmin/vmax' => ['50vmin', '50vmax', 200, 150],
        ];
    }
}
