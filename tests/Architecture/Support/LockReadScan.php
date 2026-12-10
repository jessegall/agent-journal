<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a read that locks its records past the journal builder: a lockForUpdate() or sharedLock() call, where the read
 * starts with Model::locked() instead.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class LockReadScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'lock-reads-1';
    }

    public function collect(ParsedFile $file): array
    {
        if (stripos($file->code, 'lockForUpdate') === false && stripos($file->code, 'sharedLock') === false) {
            return [];
        }

        $findings = [];

        foreach (NodeIndex::find($file->statements, self::locksPastTheBuilder(...)) as $call) {
            $findings[] = "{$file->path}:{$call->getStartLine()} locks past Model::locked()";
        }

        return $findings;
    }

    private static function locksPastTheBuilder(Node $node): bool
    {
        $isCall = $node instanceof Expr\MethodCall || $node instanceof Expr\StaticCall;

        return $isCall && $node->name instanceof Identifier
            && in_array($node->name->toLowerString(), ['lockforupdate', 'sharedlock'], true);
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
                return [new FixtureCase('a lock past the builder is found', ['tests/Fixtures/Architecture/LockReads/LockingRead.php'], ['tests/Fixtures/Architecture/LockReads/LockingRead.php:18 locks past Model::locked()'])];
            }
        };
    }
}
