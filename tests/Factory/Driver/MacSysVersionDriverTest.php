<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\MacSysVersionDriver;
use Boson\Component\OsInfo\Family;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class MacSysVersionDriverTest
{
    private const string STUBS = __DIR__ . '/../../Stub';

    public function testModernSystemVersionIsRead(): void
    {
        $driver = new MacSysVersionDriver(self::STUBS . '/11.3.SystemVersion.plist');

        Assert::same($driver->tryGetName(Family::Darwin), 'macOS');
        Assert::same($driver->tryGetVersion(Family::Darwin), '11.3');
        Assert::same($driver->tryGetCodename(Family::Darwin), 'Big Sur');
    }

    public function testLegacySystemVersionIsRead(): void
    {
        $driver = new MacSysVersionDriver(self::STUBS . '/10.10.SystemVersion.plist');

        Assert::same($driver->tryGetName(Family::Darwin), 'Mac OS X');
        Assert::same($driver->tryGetVersion(Family::Darwin), '10.10.3');
        Assert::same($driver->tryGetCodename(Family::Darwin), 'Yosemite');
    }

    /**
     * The codename is matched by the whole version prefix.
     */
    #[DataSet(['10.1.5', 'Puma'], 'not the 10.10')]
    #[DataSet(['10.16', 'Big Sur'], 'compatibility version')]
    #[DataSet(['99.0', null], 'released after the library')]
    #[DataSet(['beta14.0', null], 'non-numeric')]
    public function testCodenameIsMatchedByVersion(string $version, ?string $expected): void
    {
        $pathname = self::temporary(<<<XML
            <plist version="1.0">
            <dict>
                <key>ProductVersion</key>
                <string>{$version}</string>
            </dict>
            </plist>
            XML);

        try {
            Assert::same(new MacSysVersionDriver($pathname)->tryGetCodename(Family::Darwin), $expected);
        } finally {
            \unlink($pathname);
        }
    }

    public function testMissingKeyProvidesNothing(): void
    {
        $pathname = self::temporary(<<<'XML'
            <plist version="1.0">
            <dict>
                <key>ProductName</key>
                <string></string>
            </dict>
            </plist>
            XML);

        try {
            $driver = new MacSysVersionDriver($pathname);

            Assert::null($driver->tryGetName(Family::Darwin));
            Assert::null($driver->tryGetVersion(Family::Darwin));
            Assert::null($driver->tryGetCodename(Family::Darwin));
        } finally {
            \unlink($pathname);
        }
    }

    public function testOtherFamiliesAreIgnored(): void
    {
        $driver = new MacSysVersionDriver(self::STUBS . '/11.3.SystemVersion.plist');

        Assert::null($driver->tryGetName(Family::Linux));
        Assert::null($driver->tryGetVersion(Family::Windows));
        Assert::null($driver->tryGetCodename(Family::Linux));
    }

    public function testMissingFileProvidesNothing(): void
    {
        Assert::null(new MacSysVersionDriver(self::STUBS . '/missing.plist')->tryGetVersion(Family::Darwin));
    }

    public function testRealSystemVersionIsRead(): void
    {
        if (\PHP_OS_FAMILY !== 'Darwin') {
            throw new SkipTest('The test requires macOS');
        }

        $driver = new MacSysVersionDriver();

        Assert::same($driver->tryGetName(Family::Darwin), 'macOS');
        Assert::string((string) $driver->tryGetVersion(Family::Darwin))->matchesRegex('/^\d+\.\d+/');
        Assert::notNull($driver->tryGetCodename(Family::Darwin));
    }

    /**
     * @return non-empty-string
     */
    private static function temporary(string $contents): string
    {
        $pathname = \tempnam(\sys_get_temp_dir(), 'plist');

        if ($pathname === false || $pathname === '') {
            Assert::fail('Could not create the temporary file');
        }

        \file_put_contents($pathname, $contents);

        return $pathname;
    }
}
