<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\MacLicenseAwareDriver;
use Boson\Component\OsInfo\Family;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class MacLicenseAwareDriverTest
{
    private const string STUBS = __DIR__ . '/../../Stub';

    public function testCodenameIsReadFromLicense(): void
    {
        $driver = new MacLicenseAwareDriver(self::STUBS . '/15.0.OSXSoftwareLicense.rtf');

        Assert::same($driver->tryGetCodename(Family::Darwin), 'Sequoia');
    }

    /**
     * The codename ends before the RTF control word or the line break,
     * the license of the older systems is not uppercased.
     */
    #[DataSet(['{\\rtf1 SOFTWARE LICENSE AGREEMENT FOR macOS Sonoma\\par}', 'Sonoma'], 'control word')]
    #[DataSet(['{\\rtf1 Software License Agreement for OS X Yosemite\\par}', 'Yosemite'], 'not uppercased')]
    #[DataSet(["SOFTWARE LICENSE AGREEMENT FOR macOS Big Sur\\\nmacOS\\par", 'Big Sur'], 'line break after')]
    #[DataSet(["SOFTWARE LICENSE AGREEMENT FOR macOS\nSonoma\\par", null], 'line break before')]
    #[DataSet(['{\\rtf1 SOFTWARE LICENSE AGREEMENT\\par}', null], 'no codename')]
    #[DataSet(['', null], 'empty')]
    public function testCodenameIsReadFromLicenseText(string $license, ?string $expected): void
    {
        $pathname = self::temporary($license);

        try {
            Assert::same(new MacLicenseAwareDriver($pathname)->tryGetCodename(Family::Darwin), $expected);
        } finally {
            \unlink($pathname);
        }
    }

    public function testOtherFamiliesAreIgnored(): void
    {
        $driver = new MacLicenseAwareDriver(self::STUBS . '/15.0.OSXSoftwareLicense.rtf');

        Assert::null($driver->tryGetCodename(Family::Linux));
    }

    public function testMissingFileProvidesNothing(): void
    {
        Assert::null(new MacLicenseAwareDriver(self::STUBS . '/missing.rtf')->tryGetCodename(Family::Darwin));
    }

    /**
     * Regression: the default path contained the shell-escaped
     * space ("Setup\ Assistant.app"), so the file was never found.
     *
     * Note: the location of the license file may change between the
     *       macOS versions, so the failure points to the new location.
     */
    public function testRealCodenameIsRead(): void
    {
        if (\PHP_OS_FAMILY !== 'Darwin') {
            throw new SkipTest('The test requires macOS');
        }

        Assert::notNull(new MacLicenseAwareDriver()->tryGetCodename(Family::Darwin));
    }

    /**
     * @return non-empty-string
     */
    private static function temporary(string $contents): string
    {
        $pathname = \tempnam(\sys_get_temp_dir(), 'license');

        if ($pathname === false || $pathname === '') {
            Assert::fail('Could not create the temporary file');
        }

        \file_put_contents($pathname, $contents);

        return $pathname;
    }
}
