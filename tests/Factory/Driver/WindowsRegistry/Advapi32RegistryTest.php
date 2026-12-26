<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Factory\Driver\WindowsRegistry;

use Boson\Component\OsInfo\Factory\Driver\WindowsRegistry\Advapi32Registry;
use FFI\Env\Runtime;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Test;

#[Test]
final class Advapi32RegistryTest
{
    private const string KEY = 'SOFTWARE\Microsoft\Windows NT\CurrentVersion';

    public function testStringIsRead(): void
    {
        self::requireRegistry();

        $registry = new Advapi32Registry(self::KEY);

        Assert::same($registry->readString('CurrentBuildNumber'), (string) \PHP_WINDOWS_VERSION_BUILD);
        Assert::string($registry->readString('ProductName'))->startsWith('Windows');
    }

    /**
     * The 32-bit view of the registry, which is the default one
     * of 32-bit PHP, contains the edition of another Windows.
     */
    public function testNativeViewIsRead(): void
    {
        self::requireRegistry();

        $edition = new Advapi32Registry(self::KEY)->readString('EditionID');
        $expected = \shell_exec(\sprintf('reg query "HKLM\%s" /v EditionID /reg:64', self::KEY));

        Assert::notBlank($edition);
        Assert::string(\rtrim((string) $expected))->endsWith(' ' . $edition);
    }

    /**
     * The value of another type is not converted.
     */
    public function testValueOfAnotherTypeIsNotRead(): void
    {
        self::requireRegistry();

        Assert::same(new Advapi32Registry(self::KEY)->readString('CurrentMajorVersionNumber'), '');
    }

    public function testMissingValueIsNotRead(): void
    {
        self::requireRegistry();

        Assert::same(new Advapi32Registry(self::KEY)->readString('BosonMissingValue'), '');
    }

    /**
     * Neither the "BOSON_OS_FAMILY=Windows" override on another system
     * nor the disabled FFI must fail.
     */
    public function testUnavailableRegistryIsIgnored(): void
    {
        if (self::isRegistryAvailable()) {
            throw new SkipTest('The test requires the system without FFI or Windows libraries');
        }

        Assert::same(new Advapi32Registry(self::KEY)->readString('ProductName'), '');
    }

    private static function requireRegistry(): void
    {
        if (!self::isRegistryAvailable()) {
            throw new SkipTest('The test requires Windows and FFI');
        }
    }

    private static function isRegistryAvailable(): bool
    {
        return \PHP_OS_FAMILY === 'Windows' && Runtime::isAvailable();
    }
}
