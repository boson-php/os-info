<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo;

use Boson\Component\OsInfo\Exception\InvalidFamilyException;
use Boson\Component\OsInfo\Family\Factory\DefaultFamilyFactory;
use Boson\Component\OsInfo\Family\FamilyImpl;

require_once __DIR__ . '/Family/constants.php';

/**
 * Implements enum-like structure representing predefined
 * families of operating systems.
 *
 * Note: Impossible to implement via native PHP enum due to lack of support
 *       for properties: https://externals.io/message/126332
 */
final readonly class Family implements FamilyInterface
{
    use FamilyImpl;

    /**
     * Creates the family with the given name and parent.
     *
     * ```
     * new Family('Android', parent: Family::Linux);
     * ```
     *
     * @throws InvalidFamilyException in case of the name is empty
     */
    public function __construct(string $name, ?FamilyInterface $parent = null)
    {
        if ($name === '') {
            throw InvalidFamilyException::becauseNameIsEmpty();
        }

        $this->name = $name;
        $this->parent = $parent;
    }

    /**
     * Microsoft Windows
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const FamilyInterface Windows = Family\WINDOWS;

    /**
     * Linux distributions, a descendant of the {@see Family::Unix}
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const FamilyInterface Linux = Family\LINUX;

    /**
     * The common ancestor of all Unix-like systems
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const FamilyInterface Unix = Family\UNIX;

    /**
     * BSD systems (like FreeBSD), a descendant of the {@see Family::Unix}
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const FamilyInterface BSD = Family\BSD;

    /**
     * Solaris and illumos systems, a descendant of the {@see Family::Unix}
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const FamilyInterface Solaris = Family\SOLARIS;

    /**
     * macOS, a descendant of the {@see Family::BSD}
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const FamilyInterface Darwin = Family\DARWIN;

    /**
     * @var non-empty-array<non-empty-string, FamilyInterface>
     */
    private const array CASES = [
        'Windows' => self::Windows,
        'Unix' => self::Unix,
        'Linux' => self::Linux,
        'BSD' => self::BSD,
        'Solaris' => self::Solaris,
        'Darwin' => self::Darwin,
    ];

    /**
     * Returns the family of the current operating system.
     *
     * @api
     */
    public static function createFromGlobals(): FamilyInterface
    {
        static $family = new DefaultFamilyFactory()
            ->createFamily();

        return $family;
    }

    /**
     * Translates a string value into the corresponding {@see Family} case,
     * if any. If there is no matching case defined, it will return {@see null}.
     *
     * @api
     */
    public static function tryFrom(string $value): ?FamilyInterface
    {
        return self::CASES[$value] ?? null;
    }

    /**
     * Translates a string value into the corresponding {@see Family}
     * case, if any. If there is no matching case defined,
     * it will throw {@see \ValueError}.
     *
     * @api
     *
     * @throws \ValueError if there is no matching case defined
     */
    public static function from(string $value): FamilyInterface
    {
        return self::tryFrom($value)
            ?? throw new \ValueError(\sprintf(
                '"%s" is not a valid backing value for enum-like %s',
                $value,
                self::class,
            ));
    }

    /**
     * Return a packed {@see array} of all cases in an enumeration,
     * in order of declaration.
     *
     * @api
     *
     * @return non-empty-list<FamilyInterface>
     */
    public static function cases(): array
    {
        return \array_values(self::CASES);
    }

    /**
     * Checks whether the case-insensitive name belongs
     * to a predefined family.
     *
     * ```
     * Family::isBuiltin('linux'); // true
     * Family::isBuiltin('Haiku'); // false
     * ```
     *
     * @api
     */
    public static function isBuiltin(string $family): bool
    {
        return self::findByName($family) !== null;
    }

    /**
     * Returns the family by its case-insensitive name. The same name
     * is the same family.
     *
     * ```
     * assert(Family::of('linux') === Family::Linux);
     * assert(Family::of('Haiku') === Family::of('haiku'));
     * ```
     *
     * A custom family may be defined by the function:
     *
     * ```
     * $family = Family::of('Android', static fn(Family $base) => new Family(
     *     name: $base->name,
     *     parent: Family::Linux,
     * ));
     * ```
     *
     * @api
     *
     * @param (\Closure(self): FamilyInterface)|null $otherwise defines
     *        the family which is neither predefined nor defined yet
     *
     * @throws InvalidFamilyException in case of the name is empty
     */
    public static function of(\Stringable|string $family, ?\Closure $otherwise = null): FamilyInterface
    {
        if ($family instanceof FamilyInterface) {
            return $family;
        }

        /**
         * Note: The value must not be the family itself, otherwise the
         *       entry keeps its own key alive until the cycle collection.
         *
         * @var \WeakMap<FamilyInterface, true> $created
         */
        static $created = new \WeakMap();

        $name = (string) $family;
        $known = self::findByName($name);

        if ($known !== null) {
            return $known;
        }

        foreach ($created as $existing => $_) {
            if (\strcasecmp($existing->name, $name) === 0) {
                return $existing;
            }
        }

        $created[$result = self::create(new self($name), $otherwise)] = true;

        return $result;
    }

    /**
     * @param (\Closure(self): FamilyInterface)|null $otherwise
     */
    private static function create(self $base, ?\Closure $otherwise): FamilyInterface
    {
        if ($otherwise === null) {
            return $base;
        }

        return $otherwise($base);
    }

    /**
     * Returns the predefined family by its case-insensitive name.
     */
    private static function findByName(string $name): ?FamilyInterface
    {
        foreach (self::CASES as $case) {
            if (\strcasecmp($case->name, $name) === 0) {
                return $case;
            }
        }

        return null;
    }
}
