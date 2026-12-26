---
name: boson-os-info
description: Explains how to detect the current operating system and its family in PHP with the boson-php/os-info package (classes OperatingSystem, Family, FamilyInterface). Use when code needs the OS name, version, codename or edition, has to branch on Windows, Linux, macOS (Darwin), BSD, Solaris or Unix-like systems, or is about to compare PHP_OS_FAMILY or PHP_OS by hand.
---

# boson-os-info

`boson-php/os-info` detects the operating system the PHP process runs on: its
family (Windows, Linux, Darwin, ...) and its name, version, codename and
edition. Families form a hierarchy, so "any Unix-like system" is one check.

## Install

```bash
composer require boson-php/os-info
```

- PHP `^8.4` and `ext-pcre` are required.
- `ext-ffi` is optional. Without it the codename and the edition are `null` on
  Windows, the name and version are still detected.

## Detect the current OS

```php
use Boson\Component\OsInfo\OperatingSystem;

$os = OperatingSystem::createFromGlobals();

echo $os->family;   // "Windows" (a FamilyInterface, castable to string)
echo $os->name;     // "Windows 11"
echo $os->version;  // "10.0.26100"
echo $os->codename; // "24H2"
echo $os->edition;  // "Professional"
```

All five are readonly properties, there are no getters. `name` is always a
non-empty string, `version`, `codename` and `edition` are `?string`:

```php
$label = $os->name;

if ($os->version !== null) {
    $label .= ' ' . $os->version; // "Ubuntu 24.04"
}
```

## Detect only the family

When only the kind of the system matters, skip the full detection:

```php
use Boson\Component\OsInfo\Family;

$family = Family::createFromGlobals(); // FamilyInterface

echo $family->name;           // "Linux"
echo $family->parent?->name;  // "Unix", parent is null for a root family
```

`OperatingSystem::createFromGlobals()->family` is the same object.

## Check the family

Predefined families are the constants `Family::Windows`, `Family::Linux`,
`Family::Unix`, `Family::BSD`, `Family::Solaris` and `Family::Darwin`
(macOS is `Darwin`). Their hierarchy:

```
Windows
Unix
├── Linux
├── Solaris
└── BSD
    └── Darwin
```

Use `is()` for an "is this family or its descendant" check. This is what
platform branching almost always needs:

```php
$family->is(Family::Windows); // Windows only
$family->is(Family::Unix);    // Linux, BSD, Solaris, Darwin and Unix itself
$family->is(Family::BSD);     // BSD and Darwin (macOS)

Family::Darwin->is(Family::Unix); // true
Family::Unix->is(Family::Darwin); // false
```

Use `===` only for an exact match that must exclude descendants:

```php
if ($family === Family::BSD) {
    // BSD itself, NOT macOS
}
```

## Convert names to families

`Family` is enum-like (a class with typed constants, not a native `enum`).
`from()` and `tryFrom()` accept only the exact name (the `->name` of the
constants), like a native enum. `of()` and `isBuiltin()` are case-insensitive.

```php
Family::from('Linux');      // Family::Linux
Family::from('linux');      // throws \ValueError
Family::tryFrom('linux');   // null
Family::cases();            // [Windows, Unix, Linux, BSD, Solaris, Darwin]

Family::of('linux');        // Family::Linux
Family::of('Haiku');        // custom family named "Haiku"
Family::isBuiltin('linux'); // true
Family::isBuiltin('Haiku'); // false
```

`of()` never fails on an unknown name (only on an empty one, with
`InvalidFamilyException`), it returns a custom family without a parent. Use it
for names that come from outside. The same name gives the same object while
that object is in use.

To define a custom family with a parent, pass a function. It is called only
when the name is neither predefined nor defined yet. Its result is returned by
the next `of()` calls with the same name, so keep the name of `$base`:

```php
$android = Family::of('Android', static fn(Family $base) => new Family(
    name: $base->name,
    parent: Family::Linux,
));

$android->is(Family::Unix);        // true
Family::of('Android') === $android; // true
```

## Override detection (tests, CI)

The detected values can be replaced with the environment variables
`BOSON_OS_FAMILY`, `BOSON_OS_NAME`, `BOSON_OS_VERSION`, `BOSON_OS_CODENAME`
and `BOSON_OS_EDITION`:

```bash
BOSON_OS_FAMILY=Linux BOSON_OS_NAME="Custom OS" BOSON_OS_VERSION=1.0 php app.php
```

The family override does not emulate another system: the values without their own
override may describe the real one. Override the name and the version together
with the family.

## Gotchas

- Do not branch on `\PHP_OS_FAMILY` or `\PHP_OS` next to this package: use
  `Family::createFromGlobals()->is(...)`, which understands the hierarchy and
  honours the overrides.
- `$family === Family::Unix` is `false` on Linux and macOS. "Unix-like" is
  `$family->is(Family::Unix)`.
- `Family::Linux` and the other constants are `FamilyInterface` objects, not
  instances of `Family` and not enum cases. Type-hint `FamilyInterface`,
  never `Family`, and do not use `instanceof Family` or `->value`.
- A `match ($family) { Family::Linux => ... }` compares by identity, so it
  misses descendants and families created with `new Family(...)`. Add a
  `default` arm or use `is()`.
- Two custom families with the same name created by `new` are different
  objects. Compare them with `equals()` (case-insensitive name) or get them
  through `Family::of()`.
- `new` creates exactly what is given and does not look predefined values up:
  `new Family('Linux')` has no parent, so its `is(Family::Unix)` is `false`.
  Prefer `of()`, which resolves predefined names.
- An OS that PHP does not recognise is not an error: the family is a custom
  root one (for example named "Unknown") for which every `is(Family::X)` is
  `false`, so always keep a fallback branch.
- `version`, `codename` and `edition` are frequently `null`, on any system.
  Never concatenate or parse them unchecked.
- The format of `version` differs between systems ("10.0.26100", "24.04",
  "15.4"). Do not assume semver.
- Both `createFromGlobals()` methods cache the result for the lifetime of the
  process. Environment overrides must be set before the first call, later
  changes are ignored.
