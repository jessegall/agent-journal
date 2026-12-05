<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Agents\Enums\AccessType;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/** @implements FileScan<int> */
final readonly class AccessNeedleScan implements FileScan
{
    public function key(): string
    {
        return 'access-needle-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $lines = [];

        foreach ($finder->findInstanceOf($file->statements, FuncCall::class) as $call) {
            if ($this->usesAccessCase($call)) {
                $lines[] = $call->getStartLine();
            }
        }

        return $lines;
    }

    private function usesAccessCase(FuncCall $call): bool
    {
        if (! $call->name instanceof Name || $call->name->toLowerString() !== 'in_array'
            || $call->isFirstClassCallable()) {
            return false;
        }

        $arguments = $call->getArgs();
        $named = array_find($arguments, fn (Arg $argument) => $argument->name?->toString() === 'needle');
        $needle = ($named ?? $arguments[0] ?? null)?->value;

        return $needle instanceof ClassConstFetch
            && $needle->class instanceof Name
            && $needle->class->toString() === AccessType::class
            && $needle->name instanceof Identifier
            && $needle->name->toLowerString() !== 'class';
    }
}
