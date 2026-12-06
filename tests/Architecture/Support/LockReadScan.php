<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a read that locks its records past the journal builder: a lockForUpdate() or sharedLock() call, where the read
 * starts with Model::locked() instead.
 *
 * @implements FileScan<string>
 */
final readonly class LockReadScan implements FileScan
{
    public function key(): string
    {
        return 'lock-reads-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        if (stripos($file->code, 'lockForUpdate') === false && stripos($file->code, 'sharedLock') === false) {
            return [];
        }

        $findings = [];

        foreach (new NodeFinder()->find($file->statements, self::locksPastTheBuilder(...)) as $call) {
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
}
