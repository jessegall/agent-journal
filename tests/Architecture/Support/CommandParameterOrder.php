<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Bus\Command;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Fixtures\CommandParameterOrder\StartRunCommand;
use Tools\Refactoring\PHP\Tools\CommandParameters;

/**
 * @extends ArchitectureValidator<string>
 */
final readonly class CommandParameterOrder extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'command-parameter-order:1';
    }

    /**
     * @return list<string>
     */
    public function collect(ParsedFile $file): array
    {
        return array_keys(self::unorderedConstructors($file));
    }

    /**
     * @return array<string, list<Param>>
     */
    public static function unorderedConstructors(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $parameters = array_values($class->getMethod('__construct')->params ?? []);

            if ($class->namespacedName === null || $parameters === self::ordered($parameters)) {
                continue;
            }

            if (! self::isCommand($class)) {
                continue;
            }

            $found[$class->namespacedName->toString()] = $parameters;
        }

        return $found;
    }

    /**
     * @param  list<Param>  $parameters
     * @return list<Param>
     */
    public static function ordered(array $parameters): array
    {
        $promoted = array_filter($parameters, static fn (Param $parameter) => $parameter->flags !== 0);
        $ordered = array_values($promoted);
        usort($ordered, static fn (Param $left, Param $right) => self::groupOf($left) <=> self::groupOf($right));

        foreach (array_keys($promoted) as $index => $slot) {
            $parameters[$slot] = $ordered[$index];
        }

        return array_values($parameters);
    }

    public static function isCommand(Class_ $class): bool
    {
        $parent = $class->extends?->toString() ?? '';

        return $parent === Command::class || ParsedFile::extendsType($parent, Command::class);
    }

    private static function groupOf(Param $parameter): int
    {
        $name = $parameter->var instanceof Variable ? $parameter->var->name : '';
        $isId = is_string($name) && ($name === 'id' || str_ends_with($name, 'Id') || str_ends_with($name, 'Ids'));

        return match (true) {
            $parameter->default !== null, $parameter->variadic => 3,
            $isId => 0,
            self::isObjectType($parameter->type) => 1,
            default => 2,
        };
    }

    private static function isObjectType(mixed $type): bool
    {
        return match (true) {
            $type instanceof Name => true,
            $type instanceof NullableType => self::isObjectType($type->type),
            $type instanceof UnionType, $type instanceof IntersectionType => self::hasObjectTypes($type),
            default => false,
        };
    }

    private static function hasObjectTypes(UnionType|IntersectionType $type): bool
    {
        return array_all(
            $type->types,
            static fn ($member) => self::isObjectType($member)
                || ($member instanceof Identifier && $member->name === 'null'),
        );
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
                return [new FixtureCase('commands group their constructor parameters', ['tests/Deprecated/Fixtures/CommandParameterOrder'], ['Tests\Fixtures\CommandParameterOrder\StartRunCommand']), new FixtureCase('the scan finds the unordered command', ['tests/Deprecated/Fixtures/CommandParameterOrder/StartRunCommand.php'], [StartRunCommand::class])];
            }

            private const string FIXTURES = 'tests/Deprecated/Fixtures/CommandParameterOrder/';

            public function test_the_tool_leaves_the_fixtures_with_nothing_to_find(): void
            {
                $found = self::findingsAfterTool(new CommandParameters(), CommandParameterOrder::class, [self::FIXTURES]);

                $this->assertSame([], $found);
            }
        };
    }
}
