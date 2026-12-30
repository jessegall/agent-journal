<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Extension;
use Override;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ExtensionPlace;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The shape of an extension of several domains: its class only names them, nothing else stands in its src/, and each
 * folder under domain/ is one listed domain with its class where it belongs.
 *
 * @extends CodeValidator<string>
 */
final readonly class ExtensionShapeValidator extends CodeValidator
{
    /**
     * The methods an extension class has.
     */
    private const array METHODS = ['title', 'domains'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];
        $relative = substr($file->path, strlen(base_path()) + 1);

        foreach (ExtensionPlace::of($file->path) as $place) {
            foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
                $name = $class->namespacedName?->toString() ?? '';

                if (! str_starts_with($name, $place->namespace->namespace)) {
                    continue;
                }

                $at = "{$relative}:{$class->getStartLine()}";

                if ($class instanceof Class_ && self::implementsContract($class, Extension::class)) {
                    $facts = [...$facts, ...self::faultsOfExtension($class, $place, $at)];

                    continue;
                }

                if ($place->domainFolder === '') {
                    $facts[] = "{$at}\t{$name} stands in src/ beside the extension class: move it into a domain";
                }

                if ($class instanceof Class_ && self::implementsContract($class, Domain::class)) {
                    $expected = "domain/{$place->domainFolder}/src/{$place->domainFolder}Domain.php";

                    if ($place->inside !== $expected) {
                        $facts[] = "{$at}\t{$name} belongs in domain/<Name>/src/<Name>Domain.php";
                    }
                }
            }
        }

        return $facts;
    }

    /**
     * What is wrong with an extension class and with the domains it lists.
     *
     * @param  Class_  $class
     * @param  ExtensionPlace  $place
     * @param  string  $at
     * @return list<string>
     */
    private static function faultsOfExtension(Class_ $class, ExtensionPlace $place, string $at): array
    {
        $faults = [];
        $listed = [];

        if ($class->getProperties() !== [] || $class->getConstants() !== [] || $class->getTraitUses() !== []) {
            $faults[] = "{$at}\tThe extension class holds more than title() and domains()";
        }

        foreach ($class->getMethods() as $method) {
            if (! in_array($method->name->toString(), self::METHODS, true)) {
                $faults[] = "{$at}\tThe extension class has {$method->name->toString()}() beside title() and domains()";
            }

            if ($method->name->toString() === 'domains') {
                foreach (self::writtenList($method) as $domain) {
                    $listed[] = $domain;
                }

                if ($listed === []) {
                    $faults[] = "{$at}\tdomains() returns a list that is not written out as Domain::class entries";
                }
            }
        }

        return [...$faults, ...self::faultsOfList($listed, $place, $at)];
    }

    /**
     * The classes a domains() that only returns a written list names.
     *
     * @param  ClassMethod  $method
     * @return list<string>
     */
    private static function writtenList(ClassMethod $method): array
    {
        $only = count($method->stmts ?? []) === 1 ? $method->stmts[0] : null;

        if (! $only instanceof Return_ || ! $only->expr instanceof Array_) {
            return [];
        }

        $listed = [];

        foreach ($only->expr->items as $item) {
            if (! $item->value instanceof ClassConstFetch || ! $item->value->class instanceof Name) {
                return [];
            }

            $listed[] = $item->value->class->toString();
        }

        return $listed;
    }

    /**
     * A listed domain without its class, and a folder under domain/ that is not listed.
     *
     * @param  list<string>  $listed
     * @param  ExtensionPlace  $place
     * @param  string  $at
     * @return list<string>
     */
    private static function faultsOfList(array $listed, ExtensionPlace $place, string $at): array
    {
        if ($listed === []) {
            return [];
        }

        $faults = [];
        $folders = [];

        foreach (ParsedFile::filesMatching("{$place->root}/domain/*") as $path) {
            $folders[] = basename($path);
        }

        foreach ($listed as $class) {
            $folder = $place->namespace->partsBelow($class)[0] ?? '';

            if ($class !== $place->namespace->domainClass($folder) || ! in_array($folder, $folders, true)) {
                $faults[] = "{$at}\t{$class} is listed but has no folder under domain/ of its name";
            }
        }

        foreach ($folders as $folder) {
            if (! in_array($place->namespace->domainClass($folder), $listed, true)) {
                $faults[] = "{$at}\tdomain/{$folder} is not listed in domains()";
            }
        }

        return $faults;
    }

    /**
     * Whether the class implements the contract.
     */
    private static function implementsContract(Class_ $class, string $contract): bool
    {
        return array_any($class->implements, static fn (Name $name): bool => $name->toString() === $contract);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'An extension class only names its domains in title() and domains(), and each folder under domain/ is one of them: '
            .'move other code into a domain, or list the folder.';
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'an extension whose class only names the domains in its folders is left alone',
                        ['tests/Fixtures/ExtensionShape/Good'],
                        [],
                    ),
                    new FixtureCase(
                        'an extension with more in its class, code in src/ and a folder it does not list is found',
                        ['tests/Fixtures/ExtensionShape/Bad'],
                        [
                            'tests/Fixtures/ExtensionShape/Bad/src/CargoExtension.php:10	The extension class has routes() beside title() and domains()',
                            'tests/Fixtures/ExtensionShape/Bad/src/CargoExtension.php:10	domain/Harbours is not listed in domains()',
                            "tests/Fixtures/ExtensionShape/Bad/src/Helper.php:7	Cargo\Helper stands in src/ beside the extension class: move it into a domain",
                        ],
                    ),
                ];
            }
        };
    }
}
