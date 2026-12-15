<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The string literals of a file that hold transaction or advisory lock SQL, each with its line and the words it holds.
 * The lock of an agent's turn is left out.
 *
 * @extends CodeValidator<array{line: int, words: string}>
 */
final readonly class TransactionSqlScan extends CodeValidator
{
    private const string WORDS = '/\b(SET\s+TRANSACTION|SET\s+LOCAL|lock_timeout|statement_timeout|transaction_isolation|pg_advisory\w*|pg_try_advisory\w*)\b/i';

    /**
     * The two locks on an actor: the one of an agent's turn, which is no part of a transaction, and the one of an actor's
     * stack, which a command holds until it commits.
     */
    private const array ACTOR_LOCKS = [
        'app/Engine/Sessions/TurnLock.php',
        'app/Engine/States/StackLock.php',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'transaction-sql-3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $found = [];

        if (array_any(self::ACTOR_LOCKS, static fn (string $lock): bool => str_ends_with($file->path, $lock))) {
            return $found;
        }

        foreach (NodeIndex::find($file->statements, self::isText(...)) as $text) {
            if (self::regexMatchAll(self::WORDS, self::textOf($text), $words) > 0) {
                $found[] = [
                    'line' => $text->getStartLine(),
                    'words' => implode(', ', array_unique($words[1])),
                ];
            }
        }

        return $found;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isText(Node $node): bool
    {
        return $node instanceof String_ || $node instanceof InterpolatedStringPart;
    }

    /**
     * @param  Node  $text
     * @return string
     */
    private static function textOf(Node $text): string
    {
        return $text instanceof String_ ? $text->value : ($text instanceof InterpolatedStringPart ? $text->value : '');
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
                    new FixtureCase('a raw transaction and its sql are found (2)', [
                        'tests/Fixtures/Bus/Bypass/OpensTransaction.php',
                        'tests/Fixtures/Bus/Bypass/SetsTransactionLimit.php',
                        'tests/Fixtures/Bus/Bypass',
                    ], [[
                        'line' => 15,
                        'words' => 'SET LOCAL, lock_timeout',
                    ]]),
                ];
            }
        };
    }
}
