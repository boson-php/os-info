<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;

final readonly class WindowsGenericDriver implements
    NameDriverInterface,
    VersionDriverInterface
{
    public function tryGetName(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Windows)) {
            return null;
        }

        // The name of the "build 22631 (Windows 11)"
        \preg_match('/\(([^()]+)\)$/', \php_uname('v'), $matches);

        return $matches[1] ?? null;
    }

    public function tryGetVersion(FamilyInterface $family): ?string
    {
        // PHP defines all "PHP_WINDOWS_VERSION_*" constants on Windows
        if (!$family->is(Family::Windows) || !\defined('PHP_WINDOWS_VERSION_BUILD')) {
            return null;
        }

        return \vsprintf('%d.%d.%d', [
            \PHP_WINDOWS_VERSION_MAJOR,
            \PHP_WINDOWS_VERSION_MINOR,
            \PHP_WINDOWS_VERSION_BUILD,
        ]);
    }
}
