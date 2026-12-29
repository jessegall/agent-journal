<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\Option;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use Override;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\LocalArgumentNamer;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\LocalArgumentRenamer;

/**
 * A local handed to one of the project's constructors takes the name of the parameter it fills, and one that holds a
 * chain of filters is called $filters, never an invented name.
 * Each fault is "line<TAB>$local is $parameter".
 *
 * @extends CodeValidator<string>
 */
final readonly class LocalArgumentNameValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'local-argument-name:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/LocalArgumentNamer.php')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $parametersOf = static fn (string $class): array|null => ! self::isProjectClass($class) ? null : $file->reflectorOf($class)
            ->flatMap(static fn (Reflector $reflector) => $reflector->constructor())
            ->map(static fn (ReflectedMethod $constructor): array => array_map(
                static fn (ReflectedParameter $parameter): string => $parameter->name(),
                $constructor->parameters(),
            ))
            ->getOrElse(null);

        $givesFilters = static fn (string $class, string $name): bool => self::isProjectClass($class)
            && $file->reflectorOf($class)
                ->filter(static fn (Reflector $reflector): bool => $reflector->isSubclassOf(
                    ResourceFilters::class,
                ) && $reflector->hasMethod($name))
                ->flatMap(static fn (Reflector $reflector): Option => $reflector->method($name)->returnType())
                ->filter(static fn (DeclaredType $type): bool => array_intersect($type->names(), ['static', 'self', $class]) !== [])
                ->isDefined();

        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            foreach (LocalArgumentNamer::renamesIn(
                $method,
                $parametersOf,
                $givesFilters,
            ) as [$local, $parameter, $line]) {
                $faults[] = "{$line}\t\${$local} is \${$parameter}";
            }
        }

        return $faults;
    }

    /**
     * Whether the class is the project's own, whose parameter names the project chose.
     */
    private static function isProjectClass(string $class): bool
    {
        return str_starts_with($class, 'App\\') || str_starts_with($class, 'Domain\\') || DomainFolder::isInExtension($class) || str_starts_with($class, 'Tests\\');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Name a local after the parameter it fills, and a chain of filters $filters: php tools/refactor local-argument-renames --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new LocalArgumentRenamer();
    }

    // ----------[ Tests ]----------

    /**
     * A local named otherwise than the parameter it fills is found, and one already named so is not.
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
                        'a local named otherwise than the parameter it fills is found, and one already so named is not',
                        ['tests/Fixtures/LocalArgumentNames'],
                        ["14\t\$read is \$text"],
                        leftAfterTool: [],
                    ),
                    new FixtureCase(
                        'a local that holds a chain of filters is called filters, and two of them keep the word that tells them apart',
                        ['tests/Fixtures/FiltersLocals'],
                        ["14\t\$chosen is \$filters", "24\t\$here is \$hereFilters", "25\t\$older is \$olderFilters"],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
