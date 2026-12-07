<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Support\Reflection\Reflector;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/** @implements FileScan<array{line: int, command: string}> */
final readonly class RunContextScan implements FileScan
{
    public function key(): string
    {
        return 'run-context-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $types = new DeclaredTypeReader(static fn () => null);
        $findings = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, MethodCall::class) as $call) {
            if (! self::isJournalRun($call, $types) || $call->isFirstClassCallable()) {
                continue;
            }

            $argument = $call->getArgs()[0] ?? null;

            if ($argument === null) {
                continue;
            }

            foreach ($types->typesOf($argument->value) as $command) {
                $findings[] = ['line' => $call->getStartLine(), 'command' => $command];
            }
        }

        return $findings;
    }

    private static function isJournalRun(MethodCall $call, DeclaredTypeReader $types): bool
    {
        return $call->name instanceof Identifier && $call->name->toLowerString() === 'run'
            && array_any(
                $types->typesOf($call->var),
                static fn (string $type): bool => $type === JournalCommandDispatcher::class
                    || Reflector::factory()->isSubclassOf($type, JournalCommandDispatcher::class),
            );
    }
}
