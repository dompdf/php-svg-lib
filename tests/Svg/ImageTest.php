<?php declare(strict_types=1);

namespace Svg\Tests;

use PHPUnit\Framework\TestCase;
use Svg\DefaultStyle;
use Svg\Document;
use Svg\Surface\SurfaceInterface;

final class ImageTest extends TestCase
{
    public function testUnclosedImageDoesNotTransformFollowingText()
    {
        $svg = '<svg width="100" height="100">'
            . '<image href="example.jpg" width="10" height="10">'
            . '<text x="20" y="30">SvgLib</text></svg>';

        $this->assertSame(
            ['save', 'transform', 'drawImage', 'restore', 'save', 'transform', 'fillText', 'restore'],
            $this->render($svg)
        );
    }

    public function testClosedImageRestoresOnlyItsOwnTransform()
    {
        $svg = '<svg width="100" height="100"><g transform="translate(5,5)">'
            . '<image href="example.jpg" width="10" height="10" transform="scale(2)" />'
            . '</g></svg>';

        $this->assertSame(
            ['save', 'translate', 'save', 'scale', 'transform', 'drawImage', 'restore', 'restore'],
            $this->render($svg)
        );
    }

    private function render(string $svg): array
    {
        $document = new Document();
        $document->loadFile('data://text/plain;base64,' . base64_encode($svg));
        $document->getDimensions();

        $calls = [];
        $surface = $this->createMock(SurfaceInterface::class);
        $surface->method('getStyle')->willReturn(new DefaultStyle($document));
        foreach (['save', 'translate', 'scale', 'transform', 'drawImage', 'fillText', 'restore'] as $method) {
            $surface->method($method)->willReturnCallback(function () use (&$calls, $method) {
                $calls[] = $method;
            });
        }

        $document->render($surface);

        return $calls;
    }
}
