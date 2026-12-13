<?php

namespace Tests;

use Illuminate\Config\Repository as Config;
use Illuminate\Http\Request;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use UniSharp\LaravelFilemanager\Exceptions\InvalidPathException;
use UniSharp\LaravelFilemanager\Lfm;
use UniSharp\LaravelFilemanager\LfmPath;
use UniSharp\LaravelFilemanager\LfmUploadValidator;
use UniSharp\LaravelFilemanager\Services\ImageService;

class LfmPathSecurityTest extends TestCase
{
    public function tearDown(): void
    {
        m::close();

        parent::tearDown();
    }

    private function helper($user = '1', array $lfm = [], array $input = [])
    {
        $config = new Config(['lfm' => array_merge([
            'allow_private_folder' => true,
            'allow_shared_folder' => true,
            'shared_folder_name' => 'shares',
            'private_folder_name' => function () use ($user) {
                return $user;
            },
        ], $lfm)]);

        return new Lfm($config, Request::create('/', 'GET', $input));
    }

    public function invalidNames()
    {
        return [['..'], ['.'], ['../secret.txt'], ['a/b.jpg'], ['..\\x.jpg'], ["a\0.jpg"], [['array']]];
    }

    /**
     * @dataProvider invalidNames
     */
    public function testRejectsNamesThatLeaveTheFolder($name)
    {
        $path = new LfmPath($this->helper(), m::mock(ImageService::class));

        $this->expectException(InvalidPathException::class);

        $path->setName($name);
    }

    public function testAcceptsNormalNames()
    {
        $path = new LfmPath($this->helper(), m::mock(ImageService::class));

        foreach (['photo.jpg', 'my file (1).png', 'صورة.png', '..hidden', 'a..b.jpg', null, ''] as $name) {
            $this->assertSame($path, $path->setName($name));
        }
    }

    public function testRejectsWorkingDirWithParentSegments()
    {
        $path = new LfmPath($this->helper(), m::mock(ImageService::class));

        $this->expectException(InvalidPathException::class);

        $path->dir('/1/../2')->path('working_dir');
    }

    public function testWorkingDirFromRequestIsChecked()
    {
        $helper = $this->helper('1', [], ['working_dir' => '/shares/../2']);
        $path = new LfmPath($helper, m::mock(ImageService::class));

        $this->expectException(InvalidPathException::class);

        $path->path('working_dir');
    }

    public function testUserCanOnlyUseOwnAndSharedFolders()
    {
        $helper = $this->helper('1');

        $this->assertTrue($helper->isWorkingDirAllowed('/1'));
        $this->assertTrue($helper->isWorkingDirAllowed('/1/'));
        $this->assertTrue($helper->isWorkingDirAllowed('/1/photos'));
        $this->assertTrue($helper->isWorkingDirAllowed('/shares/docs'));

        $this->assertFalse($helper->isWorkingDirAllowed('/10'));
        $this->assertFalse($helper->isWorkingDirAllowed('/1abc'));
        $this->assertFalse($helper->isWorkingDirAllowed('/2'));
        $this->assertFalse($helper->isWorkingDirAllowed('/1/../2'));
        $this->assertFalse($helper->isWorkingDirAllowed('/shares/../2'));
        $this->assertFalse($helper->isWorkingDirAllowed('/sharesX'));
        $this->assertFalse($helper->isWorkingDirAllowed(null));
    }

    public function testSharedFolderIsDeniedWhenDisabled()
    {
        $helper = $this->helper('1', ['allow_shared_folder' => false]);

        $this->assertFalse($helper->isWorkingDirAllowed('/shares'));
        $this->assertTrue($helper->isWorkingDirAllowed('/1'));
    }

    public function testEmptyUserFolderDoesNotAllowEverything()
    {
        $helper = $this->helper('', ['allow_shared_folder' => false]);

        $this->assertFalse($helper->isWorkingDirAllowed('/2'));
    }

    public function testRenameExtensionRules()
    {
        foreach (['php', 'PHP', 'php7', 'phtml', 'phar', 'pht', 'html', 'htm', 'xhtml', 'shtml', 'htaccess', 'ini', '', 'p-p'] as $extension) {
            $this->assertFalse(LfmUploadValidator::isAllowedExtension($extension), $extension);
        }

        foreach (['jpg', 'png', 'pdf', 'docx', 'mp4'] as $extension) {
            $this->assertTrue(LfmUploadValidator::isAllowedExtension($extension), $extension);
        }

        $this->assertFalse(LfmUploadValidator::isAllowedExtension('exe', ['exe']));
    }
}
