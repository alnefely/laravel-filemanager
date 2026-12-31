<?php

namespace Tests;

use Illuminate\Config\Repository as Config;
use Illuminate\Http\Request;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use UniSharp\LaravelFilemanager\Exceptions\InvalidExtensionException;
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

    public function testRejectsWorkingDirWithoutLeadingSlash()
    {
        $path = new LfmPath($this->helper(), m::mock(ImageService::class));

        $this->expectException(InvalidPathException::class);

        // "x" would otherwise become the sibling folder "filesx".
        $path->dir('x')->path('working_dir');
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

    public function testUserWithoutPrivateFolderUsesOnlyTheSharedFolder()
    {
        foreach (['', ' ', '/', null, 'a/../b', 'a//b', 'a\\b', '..', 'shares', 'shares/1'] as $slug) {
            $helper = $this->helper($slug);

            $this->assertFalse($helper->allowFolderType('user'));
            $this->assertTrue($helper->allowFolderType('share'));
            $this->assertSame('/shares', $helper->getRootFolder());
            $this->assertTrue($helper->isWorkingDirAllowed('/shares/docs'));
            $this->assertFalse($helper->isWorkingDirAllowed('/'));
            $this->assertFalse($helper->isWorkingDirAllowed('/1'));
        }
    }

    public function testPrivateFolderCanHaveSeveralLevels()
    {
        foreach (['admins/3', '/admins/3/'] as $slug) {
            $helper = $this->helper($slug);

            $this->assertTrue($helper->allowFolderType('user'));
            $this->assertSame('/admins/3', $helper->getRootFolder());
            $this->assertTrue($helper->isWorkingDirAllowed('/admins/3'));
            $this->assertTrue($helper->isWorkingDirAllowed('/admins/3/photos'));
            $this->assertTrue($helper->isWorkingDirAllowed('/shares'));

            $this->assertFalse($helper->isWorkingDirAllowed('/admins'));
            $this->assertFalse($helper->isWorkingDirAllowed('/admins/4'));
            $this->assertFalse($helper->isWorkingDirAllowed('/admins/33'));
        }
    }

    public function testUserWithoutPrivateFolderGetsNothingWhenSharedIsOff()
    {
        $helper = $this->helper('', ['allow_shared_folder' => false]);

        $this->assertFalse($helper->usesSharedFolderOnly());
        $this->assertFalse($helper->allowFolderType('share'));
        $this->assertFalse($helper->isWorkingDirAllowed('/shares'));
    }

    public function testOnlyTheSharedFolderIsOpenWithoutPrivateFolders()
    {
        $helper = $this->helper('1', ['allow_private_folder' => false]);

        $this->assertTrue($helper->isWorkingDirAllowed('/shares'));
        $this->assertTrue($helper->isWorkingDirAllowed('/shares/docs'));

        // Folders left from a time when private folders were on.
        $this->assertFalse($helper->isWorkingDirAllowed('/1'));
        $this->assertFalse($helper->isWorkingDirAllowed('/2/photos'));
        $this->assertFalse($helper->isWorkingDirAllowed('/sharesX'));
        $this->assertFalse($helper->isWorkingDirAllowed('/shares/../2'));
    }

    public function testEverythingIsSharedWhenTheSharedFolderHasNoName()
    {
        $helper = $this->helper('1', ['allow_private_folder' => false, 'shared_folder_name' => '']);

        $this->assertTrue($helper->isWorkingDirAllowed('/docs'));
        $this->assertFalse($helper->isWorkingDirAllowed('/docs/../x'));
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

    private function upload($extension, $mimetype)
    {
        $file = m::mock(UploadedFile::class);
        $file->shouldReceive('getClientOriginalExtension')->andReturn($extension);
        $file->shouldReceive('getMimeType')->andReturn($mimetype);

        return new LfmUploadValidator($file);
    }

    public function testExtensionMatchingTheFileTypePasses()
    {
        foreach ([['jpg', 'image/jpeg'], ['JPEG', 'image/jpeg'], ['png', 'image/png'], ['pdf', 'application/pdf'],
            ['txt', 'text/plain'], ['csv', 'text/plain'], ['docx', 'application/zip']] as [$extension, $mimetype]) {
            $validator = $this->upload($extension, $mimetype);
            $this->assertSame($validator, $validator->extensionMatchesMimeType(), "$extension / $mimetype");
        }
    }

    public function misleadingExtensions()
    {
        return [['jpg', 'text/x-php'], ['png', 'text/html'], ['pdf', 'image/png'], ['xml', 'text/plain'], ['jpg', 'application/octet-stream']];
    }

    /**
     * @dataProvider misleadingExtensions
     */
    public function testExtensionNotMatchingTheFileTypeFails($extension, $mimetype)
    {
        $this->expectException(InvalidExtensionException::class);

        $this->upload($extension, $mimetype)->extensionMatchesMimeType();
    }
}
