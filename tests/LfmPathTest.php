<?php

namespace Tests;

use Illuminate\Http\Request;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use UniSharp\LaravelFilemanager\Lfm;
use UniSharp\LaravelFilemanager\LfmItem;
use UniSharp\LaravelFilemanager\LfmPath;
use UniSharp\LaravelFilemanager\Services\ImageService;

class LfmPathTest extends TestCase
{
    public function tearDown(): void
    {
        m::close();

        parent::tearDown();
    }

    public function testMagicGet()
    {
        $storage = m::mock(LfmStorage::class);

        $helper = m::mock(Lfm::class);
        $helper->shouldReceive('isValidWorkingDir')->andReturn(true);
        $helper->shouldReceive('isValidItemName')->andReturn(true);
        $helper->shouldReceive('getStorage')->with('files/bar')->andReturn($storage);
        $helper->shouldReceive('getCategoryName')->andReturn('files');
        $helper->shouldReceive('input')->with('working_dir')->andReturn('/bar');
        $helper->shouldReceive('isRunningOnWindows')->andReturn(false);
        $helper->shouldReceive('ds')->andReturn('/');

        $path = new LfmPath($helper, m::mock(ImageService::class));

        $this->assertEquals($storage, $path->storage);
    }

    public function testMagicCall()
    {
        $storage = m::mock(LfmStorage::class);
        $storage->shouldReceive('foo')->andReturn('bar');

        $helper = m::mock(Lfm::class);
        $helper->shouldReceive('isValidWorkingDir')->andReturn(true);
        $helper->shouldReceive('isValidItemName')->andReturn(true);
        $helper->shouldReceive('getStorage')->with('files/bar')->andReturn($storage);
        $helper->shouldReceive('getCategoryName')->andReturn('files');
        $helper->shouldReceive('input')->with('working_dir')->andReturn('/bar');
        $helper->shouldReceive('isRunningOnWindows')->andReturn(false);
        $helper->shouldReceive('ds')->andReturn('/');

        $path = new LfmPath($helper, m::mock(ImageService::class));

        $this->assertEquals('bar', $path->foo());
    }

    public function testDirAndNormalizeWorkingDir()
    {
        $helper = m::mock(Lfm::class);
        $helper->shouldReceive('isValidWorkingDir')->andReturn(true);
        $helper->shouldReceive('isValidItemName')->andReturn(true);
        $helper->shouldReceive('input')->with('working_dir')->once()->andReturn('foo');
        $helper->shouldReceive('isRunningOnWindows')->andReturn(false);

        $path = new LfmPath($helper, m::mock(ImageService::class));

        $this->assertEquals('foo', $path->normalizeWorkingDir());
        $this->assertEquals('bar', $path->dir('bar')->normalizeWorkingDir());
    }

    public function testSetNameAndGetName()
    {
        $helper = m::mock(Lfm::class);
        $helper->shouldReceive('isValidItemName')->andReturn(true);

        $path = new LfmPath($helper, m::mock(ImageService::class));

        $path->setName('bar');

        $this->assertEquals('bar', $path->getName());
    }

    public function testPath()
    {
        $helper = m::mock(Lfm::class);
        $helper->shouldReceive('isValidWorkingDir')->andReturn(true);
        $helper->shouldReceive('isValidItemName')->andReturn(true);
        $helper->shouldReceive('getRootFolder')->andReturn('/foo');
        $helper->shouldReceive('basePath')->andReturn(realpath(__DIR__ . '/../'));
        $helper->shouldReceive('input')->with('working_dir')->andReturnNull();
        $helper->shouldReceive('getCategoryName')->andReturn('files');
        $helper->shouldReceive('isRunningOnWindows')->andReturn(false);
        $helper->shouldReceive('ds')->andReturn('/');

        $storage = m::mock(LfmStorage::class);
        $storage->shouldReceive('rootPath')->andReturn(realpath(__DIR__ . '/../') . '/storage/app');

        $helper->shouldReceive('getStorage')->andReturn($storage);

        $path = new LfmPath($helper, m::mock(ImageService::class));

        $this->assertEquals('files/foo', $path->path());
        $this->assertEquals('files/foo/bar', $path->setName('bar')->path('storage'));
    }

    public function testUrl()
    {
        $helper = m::mock(Lfm::class);
        $helper->shouldReceive('isValidWorkingDir')->andReturn(true);
        $helper->shouldReceive('isValidItemName')->andReturn(true);
        $helper->shouldReceive('getRootFolder')->andReturn('/foo');
        $helper->shouldReceive('input')->with('working_dir')->andReturnNull();
        $helper->shouldReceive('getCategoryName')->andReturn('files');
        $helper->shouldReceive('isRunningOnWindows')->andReturn(false);
        $helper->shouldReceive('ds')->andReturn('/');

        $storage = m::mock(LfmStorage::class);
        $storage->shouldReceive('url')->andReturn('/files/foo/foo');

        $helper->shouldReceive('getStorage')->andReturn($storage);

        $path = new LfmPath($helper, m::mock(ImageService::class));

        $this->assertEquals('/files/foo/foo', $path->setName('foo')->url());
    }

    public function testFolders()
    {
        $storage = m::mock(LfmStorage::class);
        $storage->shouldReceive('directories')->andReturn(['foo/bar']);

        $helper = m::mock(Lfm::class);
        $helper->shouldReceive('isValidWorkingDir')->andReturn(true);
        $helper->shouldReceive('isValidItemName')->andReturn(true);
        $helper->shouldReceive('getCategoryName')->andReturn('files');
        $helper->shouldReceive('input')->with('working_dir')->andReturn('/shares');
        $helper->shouldReceive('input')->with('sort_type')->andReturn('alphabetic');
        $helper->shouldReceive('input')->with('sort_dir')->andReturn(null);
        $helper->shouldReceive('getStorage')->andReturn($storage);
        $helper->shouldReceive('getNameFromPath')->andReturn('bar');
        $helper->shouldReceive('getThumbFolderName')->andReturn('thumbs');
        $helper->shouldReceive('isRunningOnWindows')->andReturn(false);
        $helper->shouldReceive('ds')->andReturn('/');
        $helper->shouldReceive('config')
            ->with('item_columns')
            ->andReturn(['name', 'url', 'time', 'icon', 'is_file', 'is_image', 'thumb_url']);

        $path = new LfmPath($helper, m::mock(ImageService::class));

        $this->assertInstanceOf(LfmItem::class, $path->folders()[0]);
    }

    public function testFiles()
    {
        $storage = m::mock(LfmStorage::class);
        $storage->shouldReceive('files')->andReturn(['foo/bar']);

        $helper = m::mock(Lfm::class);
        $helper->shouldReceive('isValidWorkingDir')->andReturn(true);
        $helper->shouldReceive('isValidItemName')->andReturn(true);
        $helper->shouldReceive('getCategoryName')->andReturn('files');
        $helper->shouldReceive('input')->with('working_dir')->andReturn('/shares');
        $helper->shouldReceive('input')->with('sort_type')->andReturn('alphabetic');
        $helper->shouldReceive('input')->with('sort_dir')->andReturn(null);
        $helper->shouldReceive('getStorage')->andReturn($storage);
        $helper->shouldReceive('getNameFromPath')->andReturn('bar');
        $helper->shouldReceive('isRunningOnWindows')->andReturn(false);
        $helper->shouldReceive('ds')->andReturn('/');
        $helper->shouldReceive('config')
            ->with('item_columns')
            ->andReturn(['name', 'url', 'time', 'icon', 'is_file', 'is_image', 'thumb_url']);

        $path = new LfmPath($helper, m::mock(ImageService::class));

        $this->assertInstanceOf(LfmItem::class, $path->files()[0]);
    }

    public function testFilesTakeSizeAndDateFromTheListing()
    {
        $entry = function ($path, $bytes, $time, $is_file = true) {
            return $is_file
                ? new \League\Flysystem\FileAttributes($path, $bytes, null, $time)
                : new \League\Flysystem\DirectoryAttributes($path);
        };

        // No size() or lastModified() call is allowed on the storage.
        $storage = m::mock(LfmStorage::class);
        $storage->shouldReceive('listContents')->with(false)->andReturn([
            $entry('files/shares/small.txt', 10, 300),
            $entry('files/shares/big.txt', 5000, 100),
            $entry('files/shares/sub', null, null, false),
            $entry('files/shares/middle.txt', 200, 200),
        ]);

        $sort = ['type' => 'size', 'dir' => 'desc'];

        $helper = m::mock(Lfm::class);
        $helper->shouldReceive('isValidWorkingDir')->andReturn(true);
        $helper->shouldReceive('isValidItemName')->andReturn(true);
        $helper->shouldReceive('getCategoryName')->andReturn('files');
        $helper->shouldReceive('input')->with('working_dir')->andReturn('/shares');
        $helper->shouldReceive('input')->with('sort_type')->andReturnUsing(function () use (&$sort) {
            return $sort['type'];
        });
        $helper->shouldReceive('input')->with('sort_dir')->andReturnUsing(function () use (&$sort) {
            return $sort['dir'];
        });
        $helper->shouldReceive('getStorage')->andReturn($storage);
        $helper->shouldReceive('getNameFromPath')->andReturnUsing('basename');
        $helper->shouldReceive('isRunningOnWindows')->andReturn(false);
        $helper->shouldReceive('ds')->andReturn('/');
        $helper->shouldReceive('config')->with('item_columns')->andReturn(['name', 'time', 'size']);

        $path = new LfmPath($helper, m::mock(ImageService::class));
        $names = function () use ($path) {
            return array_values(array_map(function ($item) {
                return $item->name;
            }, $path->files()));
        };

        $this->assertSame(['big.txt', 'middle.txt', 'small.txt'], $names());

        $sort = ['type' => 'size', 'dir' => 'asc'];
        $this->assertSame(['small.txt', 'middle.txt', 'big.txt'], $names());

        $sort = ['type' => 'time', 'dir' => 'desc'];
        $this->assertSame(['small.txt', 'middle.txt', 'big.txt'], $names());

        $sort = ['type' => 'alphabetic', 'dir' => null];
        $files = array_values($path->files());
        $this->assertSame(['big.txt', 'middle.txt', 'small.txt'], $names());
        $this->assertSame(5000, $files[0]->bytes());
        $this->assertSame(100, $files[0]->time);
        $this->assertSame('4.88 kB', $files[0]->size);
    }

    public function testPretty()
    {
        $helper = m::mock(Lfm::class);
        $helper->shouldReceive('isValidWorkingDir')->andReturn(true);
        $helper->shouldReceive('isValidItemName')->andReturn(true);
        $helper->shouldReceive('getNameFromPath')->andReturn('bar');
        $helper->shouldReceive('isRunningOnWindows')->andReturn(false);
        $helper->shouldReceive('config')
            ->with('item_columns')
            ->andReturn(['name', 'url', 'time', 'icon', 'is_file', 'is_image', 'thumb_url']);

        $path = new LfmPath($helper, m::mock(ImageService::class));

        $this->assertInstanceOf(LfmItem::class, $path->pretty('foo'));
    }

    public function testCreateFolder()
    {
        $storage = m::mock(LfmStorage::class);
        $storage->shouldReceive('rootPath')->andReturn(realpath(__DIR__ . '/../') . '/storage/app');
        $storage->shouldReceive('exists')->andReturn(false);
        $storage->shouldReceive('makeDirectory')->andReturn(true);

        $helper = m::mock(Lfm::class);
        $helper->shouldReceive('isValidWorkingDir')->andReturn(true);
        $helper->shouldReceive('isValidItemName')->andReturn(true);
        $helper->shouldReceive('getStorage')->with('files/bar')->andReturn($storage);
        $helper->shouldReceive('getCategoryName')->andReturn('files');
        $helper->shouldReceive('input')->with('working_dir')->andReturn('/bar');
        $helper->shouldReceive('isRunningOnWindows')->andReturn(false);
        $helper->shouldReceive('ds')->andReturn('/');

        $path = new LfmPath($helper, m::mock(ImageService::class));

        $this->assertNull($path->createFolder('bar'));
    }

    public function testCreateFolderButFolderAlreadyExists()
    {
        $storage = m::mock(LfmStorage::class);
        $storage->shouldReceive('exists')->andReturn(true);
        $storage->shouldReceive('makeDirectory')->andReturn(true);

        $helper = m::mock(Lfm::class);
        $helper->shouldReceive('isValidWorkingDir')->andReturn(true);
        $helper->shouldReceive('isValidItemName')->andReturn(true);
        $helper->shouldReceive('getStorage')->with('files/bar')->andReturn($storage);
        $helper->shouldReceive('getCategoryName')->andReturn('files');
        $helper->shouldReceive('input')->with('working_dir')->andReturn('/bar');
        $helper->shouldReceive('isRunningOnWindows')->andReturn(false);
        $helper->shouldReceive('ds')->andReturn('/');

        $path = new LfmPath($helper, m::mock(ImageService::class));

        $this->assertFalse($path->createFolder('foo'));
    }
}
