<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Tests;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\Int_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Turns the three own methods for raised events into the one assertion of the journal of the test. Run as
 * php tools/refactor journal-raised-assertions [--apply].
 */
final class JournalRaisedAssertionWriter extends RefactorTool
{
    private const array MENTIONS = ['assertRaised', 'assertRaisedTimes', 'assertNotRaised'];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeJournalCalls(...)];
    }

    /**
     * Rewrites the calls of every file that names one of those methods.
     */
    private function writeJournalCalls(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            $this->rewrite($file);
        }
    }

    /**
     * Rewrites the calls on $this in one file.
     */
    private function rewrite(TreeFile $file): void
    {
        foreach ($file->findInstances(MethodCall::class, self::isHelperCall(...)) as $call) {
            /**
             * @var Identifier $method
             */
            $method = $call->name;
            $name = $method->toString();

            $call->var = new PropertyFetch(new Variable('this'), 'journal');
            $call->name = new Identifier('assertRaised');
            $call->args = self::argumentsOf($name, $call->getArgs());

            $file->markChanged();
        }
    }

    /**
     * Whether the call is one of the three methods on $this.
     */
    private static function isHelperCall(MethodCall $call): bool
    {
        return $call->var instanceof Variable
            && $call->var->name === 'this'
            && $call->name instanceof Identifier
            && in_array($call->name->toString(), self::MENTIONS, true)
            && ! $call->isFirstClassCallable();
    }

    /**
     * The arguments the one assertion takes in place of those of the method.
     *
     * @param  string  $helper
     * @param  array<Arg>  $arguments
     * @return array<Arg>
     */
    private static function argumentsOf(string $helper, array $arguments): array
    {
        if ($helper === 'assertNotRaised') {
            $arguments[] = self::times(new Arg(new Int_(0)));
        }

        if ($helper === 'assertRaisedTimes' && isset($arguments[1])) {
            $arguments[1] = self::times($arguments[1]);
        }

        return $arguments;
    }

    /**
     * The argument by its name, times.
     */
    private static function times(Arg $argument): Arg
    {
        $argument->name = new Identifier('times');

        return $argument;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'the three helpers on a test become the one assertion of its journal',
                        new JournalRaisedAssertionWriter(),
                        ['tests/Fixtures/RefactorTools/JournalRaisedAssertions/RaisedTest.php'],
                    ),
                ];
            }
        };
    }
}
