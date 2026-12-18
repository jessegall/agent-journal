<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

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
 * A local handed to one of the project's constructors takes the name of the parameter it fills, never an invented one.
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
        return 'local-argument-name:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/LocalArgumentNamer.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $parametersOf = static fn (string $class): array|null => ! self::isProjectClass($class) ? null : $file->reflectorOf($class)
            ->flatMap(static fn (Reflector $reflector) => $reflector->constructor())
            ->map(static fn (ReflectedMethod $constructor): array => array_map(static fn (ReflectedParameter $parameter): string => $parameter->name(), $constructor->parameters()))
            ->getOrElse(null);

        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            foreach (LocalArgumentNamer::renamesIn($method, $parametersOf) as [$local, $parameter, $line]) {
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
        return str_starts_with($class, 'App\\') || str_starts_with($class, 'Domain\\') || str_starts_with($class, 'Tests\\');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Name a local after the parameter it fills: php tools/refactor local-argument-renames --apply';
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
                        [
                            'tests/Fixtures/LocalArgumentNames',
                        ],
                        [
                            "14\t\$read is \$text",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
