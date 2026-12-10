<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use App\Support\Reflection\Reflector;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/** @extends ArchitectureValidator<array{line: int, parent: string, handler: string|null}> */
final readonly class HandledByScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'handled-by-2';
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->isAbstract() || $class->extends === null) {
                continue;
            }

            $findings[] = [
                'line' => $class->getStartLine(),
                'parent' => $class->extends->toString(),
                'handler' => self::handlerName($class),
            ];
        }

        return $findings;
    }

    private static function handlerName(Class_ $class): string|null
    {
        $handlers = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === HandledBy::class) {
                    $handlers[] = $attribute->args[0]->value ?? null;
                }
            }
        }

        if (count($handlers) !== 1) {
            return null;
        }

        return self::className($handlers[0]);
    }

    private static function className(mixed $value): string|null
    {
        if ($value instanceof ClassConstFetch && $value->class instanceof Name
            && $value->name instanceof Identifier && $value->name->toLowerString() === 'class') {
            return $value->class->toString();
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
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
                return [new FixtureCase('a missing attribute or class is found', ['tests/Fixtures/HandledBy/Commands.php.fixture'], [['line' => 11, 'parent' => 'App\Bus\Command', 'handler' => null], ['line' => 13, 'parent' => 'App\Bus\Command', 'handler' => 'Tests\Fixtures\HandledBy\MissingHandler'], ['line' => 16, 'parent' => 'App\Bus\Command', 'handler' => 'stdClass']])];
            }

            public function test_a_missing_attribute_or_class_is_found(): void
            {
                $path = base_path('tests/Fixtures/HandledBy/Commands.php.fixture');

                $this->assertSame([11, 13], self::missingHandlers(ArchitectureTester::findings(HandledByScan::class, [$path])));
            }

            public function test_every_command_names_an_existing_handler(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $missing = [];

                foreach (ArchitectureTester::findingsInFolders(HandledByScan::class, $folders) as $path => $declarations) {
                    foreach (self::missingHandlers($declarations) as $line) {
                        $missing[] = "{$path}:{$line}";
                    }
                }

                $this->assertNoResults($missing);
            }

            /**
             * @param  list<array{line: int, parent: string, handler: string|null}>  $declarations
             * @return list<int>
             */
            private static function missingHandlers(array $declarations): array
            {
                return array_column(array_filter($declarations, self::hasMissingHandler(...)), 'line');
            }

            /** @param array{line: int, parent: string, handler: string|null} $declaration */
            private static function hasMissingHandler(array $declaration): bool
            {
                $parent = $declaration['parent'];
                $handler = $declaration['handler'];

                return ($parent === Command::class || Reflector::factory()->isSubclassOf($parent, Command::class))
                    && ($handler === null || ! Reflector::isExistingClass($handler));
            }
        };
    }
}
