<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Rebuild;

use App\Engine\Bus\Command;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Testing\Attributes\Tests;
use App\Support\Reflection\Reflector;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every command, page and MCP tool of a rebuilt domain has its test: a test class that names it with
 * #[Tests(<Class>::class)]. A rebuilt domain is the folder of a class that implements the engine's Domain contract.
 * Each finding is "path<TAB>class".
 *
 * @phpstan-type RebuiltDomain array{fact: 'domain', folder: string}
 * @phpstan-type Subject array{fact: 'subject', path: string, class: string}
 * @phpstan-type Tested array{fact: 'tested', class: string}
 *
 * @extends ArchitectureValidator<RebuiltDomain|Subject|Tested>
 */
final readonly class TestedSubjectsValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'tested-subjects:1';
    }

    public function paths(): array
    {
        return [...parent::paths(), ...self::domainFolders('tests')];
    }

    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach ($file->reflectors() as $reflector) {
            $class = $reflector->name();

            if (Reflector::matchesType($class, Domain::class) && ! $reflector->isInterface()) {
                $facts[] = ['fact' => 'domain', 'folder' => dirname($relative).'/'];
            }

            if (self::isSubject($reflector->isAbstract() || $reflector->isInterface(), $class, $relative)) {
                $facts[] = ['fact' => 'subject', 'path' => $relative, 'class' => $class];
            }
        }

        foreach (new NodeFinder()->findInstanceOf($file->statements, Attribute::class) as $attribute) {
            $tested = self::testedClassOf($attribute);

            if ($tested !== null) {
                $facts[] = ['fact' => 'tested', 'class' => $tested];
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<RebuiltDomain|Subject|Tested>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $folders = [];
        $tested = [];

        foreach ($all as $fact) {
            match ($fact['fact']) {
                'domain' => $folders[] = $fact['folder'],
                'tested' => $tested[$fact['class']] = true,
                default => null,
            };
        }

        $findings = [];

        foreach ($all as $fact) {
            if ($fact['fact'] !== 'subject' || isset($tested[$fact['class']])) {
                continue;
            }

            if (array_any($folders, static fn (string $folder) => str_starts_with($fact['path'], $folder))) {
                $findings[] = "{$fact['path']}\t{$fact['class']}";
            }
        }

        sort($findings);

        return $findings;
    }

    public function message(): string
    {
        return 'Write the test of each command, page and MCP tool, naming it with #[Tests(<Class>::class)].';
    }

    /**
     * A command of the engine's bus, a page or an MCP tool: what a rebuilt domain tests.
     */
    private static function isSubject(bool $isAbstract, string $class, string $path): bool
    {
        if ($isAbstract) {
            return false;
        }

        return Reflector::matchesType($class, Command::class)
            || str_contains($path, '/Http/Pages/')
            || str_contains($path, '/Mcp/Tools/');
    }

    private static function testedClassOf(Attribute $attribute): string|null
    {
        if ($attribute->name->toString() !== Tests::class || $attribute->args === []) {
            return null;
        }

        $value = $attribute->args[0]->value;

        if (! $value instanceof ClassConstFetch || ! $value->class instanceof Name) {
            return null;
        }

        return $value->class->toString();
    }

    // ----------[ Tests ]----------

    /**
     * A rebuilt domain's command no test names is found; one a test names is not.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a command no test names is found',
                        ['tests/Deprecated/Fixtures/TestedSubjects'],
                        ["tests/Deprecated/Fixtures/TestedSubjects/src/Commands/LoneCommand.php\tTests\\Fixtures\\TestedSubjects\\src\\Commands\\LoneCommand"],
                    ),
                ];
            }
        };
    }
}
