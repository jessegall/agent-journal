<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The writes of an assignment's holder and record fields in a file that names its model, and the assignment writers
 * a state names, each with its line.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class AssignmentWriteScan extends ArchitectureValidator
{
    public const array MODELS = [
        'App\Deprecated\Records\Models\AssignmentRecord',
    ];

    /**
     * The assignment code a state never reaches: the contracts of assignments and the base of their commands.
     */
    private const string ASSIGNMENT_CONTRACTS = 'App\\Assignments\\Contracts\\';

    private const array WRITERS = ['App\Deprecated\Assignments\Commands\Support\AssignmentCommandHandler'];

    /**
     * The fields only the models and their writers set.
     */
    public const array FIELDS = [
        'record_type', 'record_id', 'holder_type', 'holder_id',
    ];

    /**
     * The calls that set fields from an array or by name.
     */
    private const array SETTERS = ['update', 'fill', 'forceFill', 'setAttribute', 'setRawAttributes', 'create'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'assignment-writes-3';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];
        $isState = NodeIndex::findFirst(
            $file->statements,
            fn (Node $node) => $node instanceof Stmt\Class_ && $node->extends?->toString() === StateEffectScan::STATE,
        ) !== null;

        if ($isState) {
            foreach (NodeIndex::find($file->statements, fn (Node $node) => self::isAssignmentType($node)) as $name) {
                /** @var Node\Name $name */
                $results[] = $name->getStartLine().' state names '.$name->toString();
            }
        }

        $namesModel = NodeIndex::findFirst(
            $file->statements,
            fn (Node $node) => $node instanceof Node\Name && in_array($node->toString(), self::MODELS, true),
        ) !== null;

        if (! $namesModel) {
            return $results;
        }

        foreach (NodeIndex::find($file->statements, fn (Node $node) => self::writesField($node)) as $write) {
            $results[] = $write->getStartLine().' writes '.self::fieldOf($write);
        }

        return $results;
    }

    private static function isAssignmentType(Node $node): bool
    {
        return $node instanceof Node\Name && self::isAssignmentClass($node->toString())
            && ! $node->getAttribute('parent') instanceof Node\UseItem;
    }

    private static function writesField(Node $node): bool
    {
        if ($node instanceof Expr\Assign && $node->var instanceof Expr\PropertyFetch) {
            return $node->var->name instanceof Node\Identifier && in_array(self::identifier($node->var->name), self::FIELDS, true);
        }

        if (! $node instanceof Expr\ArrayItem || ! $node->key instanceof String_) {
            return false;
        }

        $call = $node->getAttribute('parent')?->getAttribute('parent')?->getAttribute('parent');

        return in_array($node->key->value, self::FIELDS, true)
            && ($call instanceof Expr\MethodCall || $call instanceof Expr\StaticCall)
            && $call->name instanceof Node\Identifier && in_array(self::identifier($call->name), self::SETTERS, true);
    }

    private static function fieldOf(Node $write): string
    {
        if ($write instanceof Expr\Assign && $write->var instanceof Expr\PropertyFetch) {
            return self::identifier($write->var->name);
        }

        /** @var Expr\ArrayItem $write */
        /** @var String_ $key */
        $key = $write->key;

        return $key->value;
    }

    private static function identifier(Expr|Node\Identifier $name): string
    {
        return $name instanceof Node\Identifier ? $name->toString() : '';
    }

    private static function isAssignmentClass(string $name): bool
    {
        return str_starts_with($name, self::ASSIGNMENT_CONTRACTS)
            || in_array($name, [...self::MODELS, ...self::WRITERS], true);
    }

    // ----------[ Tests ]----------

    /**
     * An assignment's holder and record are written only by its model, and no state reaches Assignments. The commands
     * that allocate, delegate and take a task change it through the model's own transitions.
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
                return [new FixtureCase('only the assignment model writes holders', ['tests/Deprecated/Fixtures/Assignments/WriteBoundary'], ['15 state names App\Assignments\Contracts\AssignmentStorage', '17 writes holder_id']), new FixtureCase('a listener writing a holder and a state reaching a writer are named', ['tests/Deprecated/Fixtures/Assignments/WriteBoundary'], ['15 state names App\Assignments\Contracts\AssignmentStorage', '17 writes holder_id'])];
            }

            /**
             * The files that may write the fields: the assignment models.
             */
            private const array WRITERS = ['app/Deprecated/Records/Models/AssignmentRecord.php'];

            private const string FIXTURES = 'tests/Deprecated/Fixtures/Assignments/WriteBoundary';

            public function test_only_the_assignment_model_writes_holders(): void
            {
                $this->assertNoResults($this->writesIn(['app', 'domain']));
            }

            public function test_a_listener_writing_a_holder_and_a_state_reaching_a_writer_are_named(): void
            {
                $this->assertSame([
                    self::FIXTURES.'/AssignsFromAState.php:15',
                    self::FIXTURES.'/MovesTheHolder.php:17',
                ], self::locationsOf($this->writesIn([self::FIXTURES])));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function writesIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(AssignmentWriteScan::class, array_map(base_path(...), $folders)) as $path => $writes) {
                    $file = substr($path, strlen(base_path()) + 1);

                    if (str_contains($file, '/tests/')) {
                        continue;
                    }

                    if (in_array($file, self::WRITERS, true)) {
                        continue;
                    }

                    foreach ($writes as $write) {
                        [$line, $what] = explode(' ', $write, 2);
                        $found[] = "{$file}:{$line} {$what}";
                    }
                }

                sort($found);

                return $found;
            }
        };
    }
}
