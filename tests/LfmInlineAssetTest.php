<?php

namespace Tests;

use PHPUnit\Framework\TestCase;
use UniSharp\LaravelFilemanager\Lfm;

class LfmInlineAssetTest extends TestCase
{
    public function testReadsAPackageAsset()
    {
        $this->assertStringContainsString('--lfm-marker', Lfm::inlineAsset('css/lfm.css'));
        $this->assertStringContainsString('function performLfmRequest', Lfm::inlineAsset('/js/script.js'));
    }

    public function testRefusesFilesOutsideThePublicFolder()
    {
        $this->assertSame('', Lfm::inlineAsset('../composer.json'));
        $this->assertSame('', Lfm::inlineAsset('../src/Lfm.php'));
        $this->assertSame('', Lfm::inlineAsset('/etc/passwd'));
    }

    public function testMissingFileGivesEmptyString()
    {
        $this->assertSame('', Lfm::inlineAsset('css/missing.css'));
    }
}
