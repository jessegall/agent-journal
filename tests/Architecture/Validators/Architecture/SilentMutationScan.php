<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelSectionScan;
use Tests\Architecture\Support\ProjectModelList;
use Tests\Architecture\Validators\Models\ModelWriteScan;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The methods of a model's Mutations section that write the model's own row and raise no event, directly or through
 * the model's own methods, each as Class::method.
 *
 * @extends CodeValidator<string>
 */
final readonly class SilentMutationScan extends CodeValidator
{
    /**
     * The model's own methods that write its row, besides Eloquent's writes.
     */
    private const array SELF_WRITES = ['saveAndAssert', 'deleteAndAssert', 'saveOrFail'];

    /**
     * The raise.
     */
    private const string RAISE = 'raise';

    /**
     * The base of a model reached only through its root, whose change raises the event.
     */
    private const string CHILD_MODEL = 'ChildModel';

    /**
     * The call that makes a child, which raises its own event.
     */
    private const string CHILD_CREATION = '/^create[A-Z]/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'silent-mutations-3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $silent = [];
        $sections = ModelSectionScan::of($file->code);

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->extends?->getLast() === self::CHILD_MODEL) {
                continue;
            }

            $methods = $this->methodsOf($class);

            foreach ($methods as $name => $method) {
                if ($class->name === null || ! $sections->isMutation($method)) {
                    continue;
                }

                if ($this->reaches($name, $methods, $this->writesItsRecord(...))
                    && ! $this->reaches($name, $methods, $this->raises(...))) {
                    $silent[] = $class->name->toString().'::'.$name;
                }
            }
        }

        return $silent;
    }

    /**
     * @param  Class_  $class
     * @return array<string, ClassMethod>
     */
    private function methodsOf(Class_ $class): array
    {
        $methods = [];

        foreach ($class->getMethods() as $method) {
            $methods[$method->name->toString()] = $method;
        }

        return $methods;
    }

    /**
     * Whether the method, or a method of its own class it calls on $this, holds a call the check accepts.
     *
     * @param  string  $name
     * @param  array<string, ClassMethod>  $methods
     * @param  callable(Node): bool  $validation
     * @param  list<string>  $seen
     * @return bool
     */
    private function reaches(string $name, array $methods, callable $validation, array $seen = []): bool
    {
        if (in_array($name, $seen, true) || ! isset($methods[$name])) {
            return false;
        }

        $calls = NodeIndex::find($methods[$name]->stmts ?? [], $this->isSelfCall(?));

        foreach ($calls as $call) {
            if ($validation($call)) {
                return true;
            }
        }

        foreach ($calls as $call) {
            if ($call instanceof MethodCall && $call->name instanceof Identifier
                && $this->reaches($call->name->toString(), $methods, $validation, [...$seen, $name])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private function isSelfCall(Node $node): bool
    {
        if ($node instanceof MethodCall) {
            return $node->var instanceof Variable && $node->var->name === 'this';
        }

        return $node instanceof StaticCall && $node->class instanceof Name
            && in_array($node->class->toLowerString(), ['static', 'self'], true);
    }

    /**
     * @param  Node  $call
     * @return bool
     */
    private function writesItsRecord(Node $call): bool
    {
        $name = $this->calledName($call);

        return ModelWriteScan::isWrite($name) || in_array($name, self::SELF_WRITES, true);
    }

    /**
     * @param  Node  $call
     * @return bool
     */
    private function raises(Node $call): bool
    {
        $name = $this->calledName($call);

        return $name === self::RAISE || preg_match(self::CHILD_CREATION, $name) === 1;
    }

    /**
     * @param  Node  $call
     * @return string
     */
    private function calledName(Node $call): string
    {
        if (($call instanceof MethodCall || $call instanceof StaticCall) && $call->name instanceof Identifier) {
            return $call->name->toString();
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * Every method of a model's Mutations section that writes the model's row raises a named event of its own, even when
     * nothing listens to it yet. A child model's change belongs to the change of its root, and one that makes a child is
     * told by the child's event; a model on the list in SilentModels.php is written by the framework outside any unit.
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
                    new FixtureCase('every model mutation raises its event', ['tests/Fixtures/MutationEvents/FixtureNote.php'], [
                        'FixtureNote::rename',
                    ]),
                    new FixtureCase('a model on the list still has a silent mutation', ['tests/Fixtures/MutationEvents/FixtureNote.php'], [
                        'FixtureNote::rename',
                    ]),
                    new FixtureCase('a mutation that raises nothing is found', ['tests/Fixtures/MutationEvents/FixtureNote.php'], [
                        'FixtureNote::rename',
                    ]),
                ];
            }

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/MutationEvents/FixtureNote.php';

            /**
             * The silent models.
             */
            private const string SILENT_MODELS = 'tests/Architecture/SilentModels.php';

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = "Raise a named event of the model's subject group from each of these mutations:\n";

            /**
             * The list to shrink.
             */
            private const string LIST_TO_SHRINK = 'These models raise an event from every mutation now; take them off '
                .self::SILENT_MODELS.":\n";

            public function test_every_model_mutation_raises_its_event(): void
            {
                $silentModels = $this->silentModels();

                $silentMutations = array_filter(
                    $this->silentMutationsIn(ProjectModelList::files()),
                    fn (string $mutation) => ! in_array(strstr($mutation, '::', true), $silentModels, true),
                );

                $silent = array_values($silentMutations);

                $this->assertNoResults($silent, self::HOW_TO_FIX.implode("\n", $silent));
            }

            public function test_a_model_on_the_list_still_has_a_silent_mutation(): void
            {
                $stillSilent = array_map(
                    strstr(?, '::', true),
                    $this->silentMutationsIn(ProjectModelList::files()),
                );

                $converted = array_values(array_diff($this->silentModels(), $stillSilent));

                $this->assertNoResults($converted, self::LIST_TO_SHRINK.implode("\n", $converted));
            }

            public function test_a_mutation_that_raises_nothing_is_found(): void
            {
                $this->assertSame(['FixtureNote::rename'], $this->silentMutationsIn([base_path(self::FIXTURE)]));
            }

            /**
             * @param  list<string>  $files
             * @return list<string> each silent mutation as Model::method
             */
            private function silentMutationsIn(array $files): array
            {
                return CodeValidatorRegistry::findings(SilentMutationScan::class, $files);
            }

            /**
             * @return list<string>
             */
            private function silentModels(): array
            {
                /** @var array<string, string> $reasons */
                $reasons = require base_path(self::SILENT_MODELS);

                return array_keys($reasons);
            }
        };
    }
}
