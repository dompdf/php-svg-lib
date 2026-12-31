<?php

namespace Svg\Tests;

use PHPUnit\Framework\TestCase;
use Svg\Document;
use Svg\Style;
use Svg\Surface\SurfaceInterface;

class DocumentTest extends TestCase
{
    private $file;

    private function loadSvg($attributes, $content = '')
    {
        $this->file = tempnam(sys_get_temp_dir(), 'svg-');
        file_put_contents($this->file, '<svg ' . $attributes . '>' . $content . '</svg>');
        $document = new Document();
        $document->loadFile($this->file);
        return $document;
    }

    protected function tearDown(): void
    {
        if ($this->file) {
            unlink($this->file);
        }
    }

    public function testViewBoxAfterMeasuringTheDocument()
    {
        $surface = $this->createMock(SurfaceInterface::class);
        $surface->expects($this->once())->method('translate')->with(-20, 60);
        $surface->expects($this->once())->method('scale')->with(2, 2);
        $surface->method('getStyle')->willReturn(new Style());
        $surface->expects($this->once())->method('rect')->with(0, 0, 50, 25);
        $surface->expects($this->once())->method('circle')->with(50, 25, sqrt(100 ** 2 + 50 ** 2) / sqrt(2));

        $document = $this->loadSvg(
            'width="200px" height="200" viewBox="10 -5 100 50"',
            '<rect width="50%" height="50%"/><circle cx="50%" cy="50%" r="100%"/>'
        );
        $document->getDimensions();
        $document->render($surface);

        $this->assertEquals(200, $document->getWidth());
        $this->assertEquals(200, $document->getHeight());
    }

    public function testViewBoxWithoutMeasuringFirst()
    {
        $surface = $this->createMock(SurfaceInterface::class);
        $surface->expects($this->once())->method('translate')->with(20, -15);
        $surface->expects($this->once())->method('scale')->with(2, 3);

        $document = $this->loadSvg(
            'width="200" height="150" viewBox="-10,5,100,50" preserveAspectRatio="none"'
        );
        $document->render($surface);
    }

    public function testViewBoxWithSliceAlignment()
    {
        $surface = $this->createMock(SurfaceInterface::class);
        $surface->expects($this->once())->method('translate')->with(0, -100);
        $surface->expects($this->once())->method('scale')->with(2, 2);

        $document = $this->loadSvg(
            'width="200" height="100" viewBox="0 0 100 100" preserveAspectRatio="xMinYMax slice"'
        );
        $document->render($surface);
    }

    public function testViewBoxOnlyOnEachRender()
    {
        $surface = $this->createMock(SurfaceInterface::class);
        $surface->expects($this->exactly(2))->method('translate')->with(10, -5);
        $surface->expects($this->exactly(2))->method('scale')->with(1, 1);

        $document = $this->loadSvg('viewBox="-10 5 100 50"');
        $document->getDimensions();
        $document->render($surface);
        $document->render($surface);

        $this->assertEquals(100, $document->getWidth());
        $this->assertEquals(50, $document->getHeight());
    }

    public function testMalformedViewBoxIsIgnored()
    {
        $surface = $this->createMock(SurfaceInterface::class);
        $surface->expects($this->never())->method('translate');
        $surface->expects($this->never())->method('scale');

        $this->loadSvg('width="200" height="100" viewBox="0 0 invalid 10"')->render($surface);
    }

    public function testNoViewBox()
    {
        $surface = $this->createMock(SurfaceInterface::class);
        $surface->expects($this->never())->method('translate');
        $surface->expects($this->never())->method('scale');

        $this->loadSvg('width="200" height="100"')->render($surface);
    }
}
