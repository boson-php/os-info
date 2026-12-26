<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\WindowsRegistryDriver;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\Tests\Stub\InMemoryRegistry;
use Testo\Assert;
use Testo\Test;

#[Test]
final class WindowsRegistryDriverTest
{
    private const array WINDOWS_11 = [
        'EditionID' => 'Professional',
        'DisplayVersion' => '23H2',
        'ReleaseId' => '2009',
    ];

    public function testWindows11IsRead(): void
    {
        $driver = new WindowsRegistryDriver(new InMemoryRegistry(self::WINDOWS_11));

        Assert::same($driver->tryGetCodename(Family::Windows), '23H2');
        Assert::same($driver->tryGetEdition(Family::Windows), 'Professional');
    }

    /**
     * The "ReleaseId" (like "2004") is the codename before Windows 10 20H2.
     */
    public function testReleaseIdIsCodenameFallback(): void
    {
        $driver = new WindowsRegistryDriver(new InMemoryRegistry([
            ...self::WINDOWS_11,
            'DisplayVersion' => '',
        ]));

        Assert::same($driver->tryGetCodename(Family::Windows), '2009');
    }

    public function testEmptyRegistryProvidesNothing(): void
    {
        $driver = new WindowsRegistryDriver(new InMemoryRegistry());

        Assert::null($driver->tryGetCodename(Family::Windows));
        Assert::null($driver->tryGetEdition(Family::Windows));
    }

    public function testOtherFamiliesAreIgnored(): void
    {
        $driver = new WindowsRegistryDriver(new InMemoryRegistry(self::WINDOWS_11));

        Assert::null($driver->tryGetCodename(Family::Linux));
        Assert::null($driver->tryGetEdition(Family::Linux));
    }
}
