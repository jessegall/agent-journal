<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A model method that takes or returns a stack target or an agent context; a domain model names an actor or a state
 * instead. Each fault is "line<TAB>Class::method()".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class AgentModelMethodValidator extends ArchitectureValidator
{
    /**
     * The types of an agent's stack and request, which no domain model takes or gives back.
     */
    private const array AGENT_TYPES = ['App\Deprecated\States\Data\StackTarget', 'App\Agents\AgentContext'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'agent-model-methods:1';
    }

    public function paths(): array
    {
        return [base_path('domain')];
    }

    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch('#/Models/[^/]+\.php$#', $file->path) !== 1) {
            return [];
        }

        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach ($class->getMethods() as $method) {
                if (self::namesAnAgent($method)) {
                    $name = $class->name?->toString().'::'.$method->name->toString().'()';
                    $faults[] = $method->getStartLine()."\t".$name;
                }
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'A domain model names an agent stack or request; it should name an actor or a state instead.';
    }

    private static function namesAnAgent(ClassMethod $method): bool
    {
        $types = [$method->returnType, ...array_map(fn (Node\Param $parameter) => $parameter->type, $method->params)];
        $names = array_merge([], ...array_map(self::typeNames(...), $types));

        return array_intersect($names, self::AGENT_TYPES) !== [];
    }

    /**
     * @return list<string>
     */
    private static function typeNames(Node|null $type = null): array
    {
        return match (true) {
            $type instanceof Name => [$type->toString()],
            $type instanceof NullableType => self::typeNames($type->type),
            $type instanceof UnionType => array_merge([], ...array_map(self::typeNames(...), $type->types)),
            default => [],
        };
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [new FixtureCase('a planted agent column and model method are found (2)', ['tests/Deprecated/Fixtures/Boundary/AgentColumns'], ['16	PlantedJob::startFor()', '18	PlantedJob::worker()'])];
            }
        };
    }
}
