<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A lock on the database before something is written: a query that locks what it reads, or a lock by name. A record is
 * locked by the write itself, and a command that meets another is done again. Each finding is "file:line what".
 *
 * @extends CodeValidator<string>
 */
final readonly class LockFreeValidator extends CodeValidator
{
    /**
     * The methods of a query that lock the rows it reads.
     */
    private const array LOCKING_CALLS = ['lockForUpdate', 'sharedLock', 'lockForChange'];

    /**
     * What a query says that locks rows, or takes a lock by name.
     */
    private const string LOCKING_WORDS = '/\bfor (no key )?update\b|\bfor (key )?share\b|pg_(try_)?advisory\w*/i';

    /**
     * The one lock by name there is. It never waits: it keeps two workers from the hooks or the turn of one agent.
     */
    private const array WITHOUT_WAITING = ['app/Engine/Domains/ConnectionLock.php'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'lock-free:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (array_any(self::WITHOUT_WAITING, str_ends_with($file->path, ?))) {
            return [];
        }

        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            if ($call->name instanceof Identifier && in_array($call->name->toString(), self::LOCKING_CALLS, true)) {
                $found[] = "{$call->name->getStartLine()}\t{$call->name->toString()}()";
            }
        }

        foreach ([String_::class, InterpolatedStringPart::class] as $textType) {
            foreach (NodeIndex::findInstanceOf($file->statements, $textType) as $text) {
                if (self::regexMatchAll(self::LOCKING_WORDS, $text->value, $words) > 0) {
                    $found[] = "{$text->getStartLine()}\t{$words[0][0]}";
                }
            }
        }

        return $found;
    }

    /**
     * Every lock that was found.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $findings = [];

        foreach ($facts as $path => $locks) {
            foreach ($locks as $lock) {
                $findings[] = "{$path}:{$lock}";
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Lock nothing before it is written: read the record, change it and save it in the command. When another '
            .'changed it meanwhile, the bus does the command again; a unique index keeps two from adding the same';
    }

    // ----------[ Tests ]----------

    /**
     * A locking call and a locking query are found; a text that only holds the words in another sense is not.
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
                    new FixtureCase('each lock before a write is found (4)', ['tests/Fixtures/LockFree'], [
                        "tests/Fixtures/LockFree/Shelf.php:14\tlockForUpdate()",
                        "tests/Fixtures/LockFree/Shelf.php:15\tsharedLock()",
                        "tests/Fixtures/LockFree/Shelf.php:16\tpg_advisory_xact_lock",
                        "tests/Fixtures/LockFree/Shelf.php:17\tfor update",
                    ]),
                ];
            }
        };
    }
}
