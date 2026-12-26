<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests\Stub;

use Boson\Component\OsInfo\Factory\Driver\WindowsRegistry\RegistryInterface;

final readonly class InMemoryRegistry implements RegistryInterface
{
    public function __construct(
        /**
         * @var array<non-empty-string, string>
         */
        private array $values = [],
    ) {}

    public function readString(string $name): string
    {
        return $this->values[$name] ?? '';
    }
}
