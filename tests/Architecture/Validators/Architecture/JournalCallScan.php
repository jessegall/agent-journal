<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each method a file calls on the test journal: a call whose chain starts at $this->journal or at a $journal handed
 * in, so a method of the same name on another object never counts as the journal's.
 *
 * @extends CodeValidator<array{line: int, method: string}>
 */
final readonly class JournalCallScan extends CodeValidator
{
    /**
     * The journal.
     */
    private const string JOURNAL = 'journal';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'journal-calls-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $calls = NodeIndex::findInstanceOf($file->statements, Expr\MethodCall::class);
        $journalCalls = array_filter($calls, self::isOnTheJournal(...));

        return array_values(array_map(self::resultOf(...), $journalCalls));
    }

    /**
     * @param  Expr\MethodCall  $call
     * @return bool
     */
    private static function isOnTheJournal(Expr\MethodCall $call): bool
    {
        return $call->name instanceof Node\Identifier && self::isJournal(self::rootOf($call));
    }

    /**
     * Where a chain of calls starts: the object the first call of the chain is made on.
     */
    private static function rootOf(Expr\MethodCall $call): Expr
    {
        $receiver = $call->var;

        while ($receiver instanceof Expr\MethodCall) {
            $receiver = $receiver->var;
        }

        return $receiver;
    }

    /**
     * @param  Expr  $root
     * @return bool
     */
    private static function isJournal(Expr $root): bool
    {
        if ($root instanceof Expr\Variable) {
            return $root->name === self::JOURNAL;
        }

        return $root instanceof Expr\PropertyFetch
            && $root->var instanceof Expr\Variable
            && $root->var->name === 'this'
            && $root->name instanceof Node\Identifier
            && $root->name->toString() === self::JOURNAL;
    }

    /**
     * @param  Expr\MethodCall  $call
     * @return array{line: int, method: string}
     */
    private static function resultOf(Expr\MethodCall $call): array
    {
        $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';

        return [
            'line' => $call->getStartLine(),
            'method' => $name,
        ];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                    new FixtureCase('only calls on the journal count as its verbs', ['tests/Fixtures/JournalCalls/JournalCaller.php'], [
                        [
                            'line' => 17,
                            'method' => 'put',
                        ],
                        [
                            'line' => 22,
                            'method' => 'idleAgent',
                        ],
                        [
                            'line' => 22,
                            'method' => 'owner',
                        ],
                        [
                            'line' => 27,
                            'method' => 'run',
                        ],
                    ]),
                ];
            }
        };
    }
}
