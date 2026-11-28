# AGENTS.md

## Project

`danilovl/sqids-bundle` is a Symfony bundle that integrates [sqids/sqids](https://github.com/sqids/sqids-php), the successor of Hashids.
It hides numeric ids in URLs (`/user/snDrTH0ufh` instead of `/user/1`).

Features:
- `SqidsService` (`SqidsServiceInterface`, extends `Sqids\SqidsInterface`):
  - `encode()`, `decode()`
  - `encodeOne()`, `decodeOne()`
- Twig filters `sqids_encode` (int or list), `sqids_decode`
- `SqidsParamConverter` (argument value resolver): decodes request attributes before `EntityValueResolver` loads the entity.
  The decoded keys are:
  - the identifier fields of a Doctrine entity argument
  - the argument name
  - the request attributes named in `#[MapEntity(mapping: ...)]` and `#[MapEntity(id: ...)]`
  - the name of a non-class argument (`int $id`)
- `#[SqidsRequestConverterAttribute(requestAttributesKeys: [...])]` on a controller method or class. `KernelListener` decodes the listed request attributes on `kernel.controller`.

Requirements: PHP 8.5+, Symfony 8.0+ (`framework-bundle`, `twig-bundle`, `doctrine-bridge`, `yaml`), `doctrine/orm` 3, `sqids/sqids` 0.5, `ext-gmp` or `ext-bcmath`.

Sqids is not compatible with Hashids: the same number gives another id, and there is no salt (shuffle the alphabet instead) and no hex encoding.

## Commands

```bash
composer tests            # vendor/bin/phpunit tests/Suite
composer phpstan          # level 9, includes the app.* rules of danilovl/phpstan-rules
composer cs-fixer         # fix code style
composer cs-fixer-check   # dry run (used in CI)
```

Docker: `docker-compose up -d`, then run the commands in the `php` service (`docker-compose exec php composer tests`).

## Structure

```
src/
  Attribute/            SqidsRequestConverterAttribute
  DependencyInjection/  Configuration, SqidsExtension
  EventListener/        KernelListener (kernel.controller, reads the attribute)
  Interfaces/           SqidsServiceInterface
  ParamConverter/       SqidsParamConverter (controller.argument_value_resolver, priority 222)
  Request/              SqidsRequestDecoder: decodes request attributes, shared by the listener and the resolver
  Resources/config/     services.yaml, twig.yaml (loaded: private Sqids\Sqids service + SqidsService) and equivalent services.php, twig.php
  Service/              SqidsService
  Twig/                 SqidsExtension
  SqidsBundle.php
tests/
  Suite/                tests only
    Unit/               mirrors src/
    Functional/         boots the real kernel and handles HTTP requests
  Support/              helper code only
    Factory/            SqidsServiceFactory
    Kernel/TestKernel.php
    Mock/<Feature>/     controllers, entities used by tests
```

## Architecture

- Bundle options (`danilovl_sqids`), exposed as `danilovl.sqids.<option>` container parameters:
  - `alphabet` (`Sqids::DEFAULT_ALPHABET`; at least 3 unique ASCII characters, no spaces; validated in `Configuration`)
  - `min_length` (0, max 255)
  - `blocklist` (`Sqids::DEFAULT_BLOCKLIST`; `[]` disables it)
  - `enable_param_converter` (false): enables both `SqidsParamConverter` and `KernelListener`
- `Sqids\Sqids` decodes any string of alphabet characters, so several ids give the same numbers (`snDrTH0ufa` and `snDrTH0ufh` are both `[1]`).
  `SqidsService::decode()` accepts only the canonical id: `encode(decode($id)) === $id`. Otherwise, and on int overflow, it returns `[]`.
  Never inject `Sqids\Sqids` directly into code that decodes user input.
- `encode()` throws `InvalidArgumentException` for a negative number (Hashids returned `''`).
- `SqidsRequestDecoder` replaces a request attribute only when:
  - the value is a string (an int was already decoded and is never decoded again)
  - `decodeOne()` returns a number
  
  Anything else stays untouched, so `EntityValueResolver` answers 404.
- Plain numeric strings can be valid ids (`'48'` decodes to `[40]` with the default alphabet). Never decode the same attribute twice and never cast a decoded value back to a string.
- Service config exists in two formats. `SqidsExtension` loads the YAML files; `services.php`/`twig.php` are the same definitions in PHP. Change both together: `PhpConfigTest` fails when they differ (class, visibility, autowire, autoconfigure, arguments, tags, aliases).
- `SqidsParamConverter` always returns `[]`: it only rewrites request attributes, the value is resolved by the next resolvers.
  It runs once per controller argument.
- Entity identifiers:
  - read from Doctrine metadata (`doctrine` service, optional)
  - fall back to `#[ORM\Id]` on the class and its parents
- `KernelListener` reads the attribute through `ControllerEvent::getAttributes()`: it works for `[$object, 'method']`, invokable controllers and closures, on the method and on the class.

## Code style

- PHP 8.5+. Every file starts with `<?php declare(strict_types=1);` on one line.
- Strict types for all properties, parameters and return types; typed constants (`private const int LIMIT = 15;`).
- `readonly class` for services, listeners and resolvers, with constructor promotion.
- Group imports from one namespace: `use Symfony\Component\HttpFoundation\{Request, Response};`. Global classes are imported via `use` (`use ReflectionClass;`).
- `new` without empty parentheses: `new Sqids`.
- `static fn` only for short one-line expressions without `$this`. Otherwise use a regular (`static`) closure; move multi-line logic into a method.
- Named arguments where they make multi-parameter calls easier to read (`new Sqids(alphabet: ..., minLength: ...)`).
- No array shapes `array{...}` in `src`: pass structured data as objects. Data provider rows in tests are allowed.
- No nested array functions (`array_values(array_unique($x))`): one operation per statement.
- Conditions:
  - Keep conditions simple: no call chains or calculations inside `if`, assign them to variables first.
  - A method call with arguments is not allowed directly in `if`/`elseif`/`while`/`do`/ternary/`foreach`/`match`/`switch`: assign it to a variable first.
  - Built-in functions (`is_string()`, `count()`, `in_array()`) are allowed.
- Array index: only a variable, constant or literal inside `[...]`.
- Arguments of a call:
  - no `sprintf()` result passed directly as an argument; assign it to `$message` first;
  - no object created with several arguments passed directly as an argument (also `throw new X(new Y($a, $b))`); attribute arguments are not affected;
  - no chain of two or more calls passed as an argument.
- A constructor with a single parameter is declared on one line: `public function __construct(private Foo $foo) {}`.
- Comments only explain a non-obvious "why"; nothing that restates the code.
- PSR-12 and `.php-cs-fixer.dist.php`.
- PHPStan level 9. Fix errors in code. Never add baseline entries or `ignoreErrors` without explicit user confirmation.

The rules marked with an identifier are enforced by the dev dependency [`danilovl/phpstan-rules`](../phpstan-rules), registered automatically by `phpstan/extension-installer`. New rules and changes to the rules go to that package, not to this project:

| Identifier | Rule |
|---|---|
| `app.noArrayShape` | no `array{...}` in src |
| `app.nestedArrayFunction` | no `array_*()` as argument of another function |
| `app.callInCondition` | no method call with arguments in a control structure |
| `app.computedArrayKey` | only variable/constant/literal as array key |
| `app.sprintfArgument` | no `sprintf()` as argument |
| `app.newArgument` | no multi-argument `new` as argument |
| `app.callChainArgument` | no call chain as argument |
| `app.singleParameterConstructor` | single-parameter constructor on one line |
| `app.testMethodOrder` | method order in test classes |
| `app.testMethodName` | test name max 40 characters |

## Tests

- `tests/Suite` contains only tests and `tests/Support` only helper code. Do not leave empty directories. The structure of `tests/Suite/Unit` mirrors `src/`.
- Unit tests: `PHPUnit\Framework\TestCase`, no kernel, dependencies via `createStub()`.
- Functional tests boot `Support/Kernel/TestKernel`, passing the bundle config to its constructor. Requests go through `$kernel->handle()`.
- Method order in a test class:
  1. properties
  2. `setUp`/`tearDown`
  3. test methods
  4. data providers (`public static function provide...Cases(): Generator`), after all tests
  5. private/protected helpers
- Test name: describe the behaviour in 3–5 words, max 40 characters including `test` (`testNumericStringNotDecodedTwice`). Details go into the body and assertions.
- Data provider name: `provide<Test>Cases` (`php_unit_data_provider_name`).
- Assertions are called via `$this->`. `self::` only in static data providers.
- The code style rules apply to tests too: assign call chains and `sprintf()` messages to variables before asserting.
- Ids depend on the alphabet: take them from data providers or encode them with the service in the test; the test alphabet is `SqidsServiceFactory::ALPHABET`.
- A test that catches a found bug is never weakened to match the current behaviour: fix the code.
- No external services. Filesystem only in temporary directories.
- Cover new behaviour with many use cases: valid input, invalid input (foreign characters, non-canonical id, multi-number id, numeric string, overflow), edge cases.
- Run the checks once at the end of a task, not after every change: `composer tests`, `composer phpstan`, `composer cs-fixer-check`.
