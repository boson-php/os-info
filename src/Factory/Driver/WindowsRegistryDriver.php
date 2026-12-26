<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\WindowsRegistry\Advapi32Registry;
use Boson\Component\OsInfo\Factory\Driver\WindowsRegistry\RegistryInterface;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;

final readonly class WindowsRegistryDriver implements
    CodenameDriverInterface,
    EditionDriverInterface
{
    /**
     * @var non-empty-string
     */
    private const string REG_PATH_OS_INFO = 'SOFTWARE\Microsoft\Windows NT\CurrentVersion';

    /**
     * @var non-empty-string
     */
    private const string REG_KEY_EDITION = 'EditionID';

    /**
     * The feature update name (like "23H2") since Windows 10 20H2.
     *
     * @var non-empty-string
     */
    private const string REG_KEY_CODENAME = 'DisplayVersion';

    /**
     * The feature update name (like "2004") before Windows 10 20H2.
     *
     * @var non-empty-string
     */
    private const string REG_KEY_CODENAME_LEGACY = 'ReleaseId';

    public function __construct(
        /**
         * @internal the source of the values is replaceable for the testing purposes only
         */
        private RegistryInterface $registry = new Advapi32Registry(self::REG_PATH_OS_INFO),
    ) {}

    public function tryGetCodename(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Windows)) {
            return null;
        }

        return $this->tryReadValue(self::REG_KEY_CODENAME)
            ?? $this->tryReadValue(self::REG_KEY_CODENAME_LEGACY);
    }

    public function tryGetEdition(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Windows)) {
            return null;
        }

        return $this->tryReadValue(self::REG_KEY_EDITION);
    }

    /**
     * @param non-empty-string $name
     *
     * @return non-empty-string|null
     */
    private function tryReadValue(string $name): ?string
    {
        $value = $this->registry->readString($name);

        if ($value === '') {
            return null;
        }

        return $value;
    }
}
