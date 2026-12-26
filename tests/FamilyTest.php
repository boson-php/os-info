<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests;

use Boson\Component\OsInfo\Exception\InvalidFamilyException;
use Boson\Component\OsInfo\Family;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class FamilyTest
{
    public function testEachCaseIsResolvedByItsName(): void
    {
        foreach (Family::cases() as $case) {
            Assert::same(Family::tryFrom($case->name), $case);
            Assert::same(Family::from($case->name), $case);
            Assert::same(Family::of($case->name), $case);
        }
    }

    public function testOnlyExactNameIsCase(): void
    {
        foreach (Family::cases() as $case) {
            $name = \strtolower($case->name);

            Assert::null(Family::tryFrom($name));
            Assert::same(Family::of($name), $case);
            Assert::true(Family::isBuiltin($name));
        }
    }

    public function testTryFromWithInvalidValues(): void
    {
        Assert::null(Family::tryFrom('invalid'));
        Assert::null(Family::tryFrom(''));
        Assert::null(Family::tryFrom('win'));
        Assert::null(Family::tryFrom('lin'));
    }

    public function testFromWithInvalidValuesThrowsValueError(): void
    {
        Expect::exception(\ValueError::class)
            ->withMessage('"invalid" is not a valid backing value for enum-like Boson\Component\OsInfo\Family');

        Family::from('invalid');
    }

    public function testCasesReturnsAllFamilies(): void
    {
        Assert::same(Family::cases(), [
            Family::Windows,
            Family::Unix,
            Family::Linux,
            Family::BSD,
            Family::Solaris,
            Family::Darwin,
        ]);
    }

    public function testCustomFamilyInheritsParent(): void
    {
        $custom = new Family('Android', Family::Linux);

        Assert::same($custom->name, 'Android');
        Assert::true($custom->is(Family::Linux));
        Assert::true($custom->is(Family::Unix));
        Assert::false($custom->is(Family::Windows));
        Assert::false(Family::Linux->is($custom));
    }

    public function testFamilyIsConvertedToName(): void
    {
        Assert::same((string) Family::Linux, 'Linux');
        Assert::same(Family::Linux->toString(), 'Linux');
        Assert::same((string) new Family('Haiku'), 'Haiku');
    }

    public function testFamilyHierarchy(): void
    {
        Assert::true(Family::Linux->is(Family::Unix));

        Assert::true(Family::BSD->is(Family::Unix));

        // Solaris is a System V descendant of Unix, not BSD
        Assert::false(Family::Solaris->is(Family::BSD));
        Assert::true(Family::Solaris->is(Family::Unix));

        Assert::true(Family::Darwin->is(Family::BSD));
        Assert::true(Family::Darwin->is(Family::Unix));

        Assert::false(Family::Windows->is(Family::Unix));

        Assert::false(Family::Unix->is(Family::Linux));
    }

    public function testFamilyNames(): void
    {
        Assert::same(Family::Windows->name, 'Windows');
        Assert::same(Family::Linux->name, 'Linux');
        Assert::same(Family::Unix->name, 'Unix');
        Assert::same(Family::BSD->name, 'BSD');
        Assert::same(Family::Solaris->name, 'Solaris');
        Assert::same(Family::Darwin->name, 'Darwin');
    }

    public function testFamilyParents(): void
    {
        Assert::null(Family::Windows->parent);
        Assert::null(Family::Unix->parent);
        Assert::same(Family::Linux->parent, Family::Unix);
        Assert::same(Family::BSD->parent, Family::Unix);
        Assert::same(Family::Solaris->parent, Family::Unix);
        Assert::same(Family::Darwin->parent, Family::BSD);
    }

    public function testFamilyWithPredefinedNameIsCreated(): void
    {
        $custom = new Family('linux');

        Assert::same($custom->name, 'linux');
        Assert::null($custom->parent);
        Assert::notSame($custom, Family::Linux);
        Assert::true($custom->equals(Family::Linux));
    }

    public function testEmptyNameIsRejected(): never
    {
        Expect::exception(InvalidFamilyException::class);

        Family::of('');
    }

    public function testCustomFamilyNameIsCaseInsensitive(): void
    {
        Assert::true(new Family('Haiku')->equals(new Family('haiku')));
        Assert::false(new Family('Haiku')->equals(new Family('Plan9')));
    }

    public function testIsBuiltin(): void
    {
        Assert::true(Family::isBuiltin('Linux'));
        Assert::true(Family::isBuiltin('linux'));
        Assert::false(Family::isBuiltin('Haiku'));
    }

    public function testUnusedCustomFamilyIsNotKept(): void
    {
        $reference = \WeakReference::create(Family::of('Unused'));

        // Freed right after the last reference is removed,
        // without waiting for the cycle collector
        Assert::null($reference->get());
    }

    public function testCustomFamilyIsCreatedOnce(): void
    {
        $custom = Family::of('Haiku');

        Assert::same($custom->name, 'Haiku');
        Assert::same(Family::of('haiku'), $custom);
        Assert::same(Family::of($custom), $custom);
        Assert::same(Family::of('linux'), Family::Linux);
        Assert::same(Family::of(Family::Darwin), Family::Darwin);
        Assert::notSame(new Family('Haiku'), $custom);
    }

    public function testCustomFamilyIsCreatedByFunction(): void
    {
        $custom = Family::of('Android', static fn(Family $base): Family => new Family(
            name: $base->name,
            parent: Family::Linux,
        ));

        Assert::same($custom->name, 'Android');
        Assert::same($custom->parent, Family::Linux);
        Assert::same(Family::of('android'), $custom);
    }

    public function testKnownFamilyIsNotCreatedByFunction(): void
    {
        $otherwise = static function (): never {
            Assert::fail('The function must not be called');
        };

        $given = new Family('Plan9');
        $created = Family::of('Haiku');

        Assert::same(Family::of($given, $otherwise), $given);
        Assert::same(Family::of('linux', $otherwise), Family::Linux);
        Assert::same(Family::of('Haiku', $otherwise), $created);
    }
}
