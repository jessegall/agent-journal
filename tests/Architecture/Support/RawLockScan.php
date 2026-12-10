<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The lines of a file that lock rows with a raw clause: lockForUpdate(), sharedLock(), or lock() given SQL such as
 * 'for key share'. A read locks through locked() with a ReadLock instead.
 *
 * @extends ArchitectureValidator<int>
 */
final readonly class RawLockScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'raw-locks-1';
    }

    public function collect(ParsedFile $file): array
    {
        $calls = NodeIndex::find($file->statements, self::isRawLock(...));
        $lines = array_values(array_unique(array_map(self::lineOf(...), $calls)));
        sort($lines);

        return $lines;
    }

    private static function isRawLock(Node $node): bool
    {
        if (! $node instanceof MethodCall || ! $node->name instanceof Identifier || $node->isFirstClassCallable()) {
            return false;
        }

        $name = $node->name->toString();

        if (in_array($name, ['lockForUpdate', 'sharedLock'], true)) {
            return true;
        }

        $first = $node->getArgs()[0]->value ?? null;

        return $name === 'lock' && $first instanceof String_ && str_starts_with(strtolower($first->value), 'for ');
    }

    private static function lineOf(Node $call): int
    {
        return $call->getStartLine();
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a raw lock clause is found and a cache lock is not', ['tests/Fixtures/RawLocks'], [16, 17])];
    }
}
