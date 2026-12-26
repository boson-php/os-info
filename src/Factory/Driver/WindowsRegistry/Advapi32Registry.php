<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver\WindowsRegistry;

use FFI\Env\Runtime;
use FFI\Exception as FFIException;

/**
 * Reads the values of the HKLM registry key using the advapi32 library,
 * the unavailable library (like on any OS except Windows) reads nothing.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\OsInfo
 */
final class Advapi32Registry implements RegistryInterface
{
    /**
     * Restricts the type of the value to the REG_SZ.
     */
    private const int RRF_RT_REG_SZ = 0x00000002;

    /**
     * Selects the 64-bit view of the registry.
     */
    private const int RRF_SUBKEY_WOW6464KEY = 0x00010000;

    /**
     * Note: The negative value is used, since the original
     *       "0x80000002" is a float on 32-bit PHP.
     */
    private const int HKEY_LOCAL_MACHINE = -0x7FFFFFFE;

    /**
     * The maximum size of the string value, including the terminating zero.
     */
    private const int BUFFER_SIZE = 255;

    private Advapi32 $advapi32 {
        get => $this->advapi32 ??= new Advapi32();
    }

    public function __construct(
        /**
         * @var non-empty-string
         */
        private readonly string $key,
    ) {}

    public function readString(string $name): string
    {
        if (!Runtime::isAvailable()) {
            return '';
        }

        try {
            $buffer = $this->advapi32->new(\sprintf('char[%d]', self::BUFFER_SIZE));
            $size = $this->advapi32->new('DWORD');
            $size->cdata = self::BUFFER_SIZE; // @phpstan-ignore property.notFound

            $status = $this->advapi32->RegGetValueA(
                hKey: $this->advapi32->cast('HKEY', self::HKEY_LOCAL_MACHINE),
                lpSubKey: $this->key,
                lpValue: $name,
                // The 32-bit view, which is the default one of 32-bit PHP,
                // contains the edition of another Windows
                dwFlags: self::RRF_RT_REG_SZ | self::RRF_SUBKEY_WOW6464KEY,
                pdwType: null,
                pvData: \FFI::addr($buffer),
                pcbData: \FFI::addr($size),
            );
        } catch (FFIException) {
            // The library cannot be loaded (like on any OS except Windows)
            return '';
        }

        if ($status !== 0) {
            return '';
        }

        // The size includes the terminating zero
        return \rtrim(\FFI::string($buffer, self::toSize($size->cdata)), "\0");
    }

    /**
     * @return int<0, max>
     */
    private static function toSize(mixed $value): int
    {
        if (!\is_int($value) || $value < 0) {
            return 0;
        }

        return $value;
    }
}
