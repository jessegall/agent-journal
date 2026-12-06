<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Actors\ActorReference;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every ActorReference::of given a value declared to be an ActorReference: a reference passed to it only comes back as
 * a copy of itself, so the reference is used as it is.
 *
 * @implements FileScan<array{line: int}>
 */
final readonly class ActorReferenceCopyScan implements FileScan
{
    private DeclaredTypeReader $types;

    public function __construct()
    {
        $this->types = new DeclaredTypeReader(fn (array $receivers, string $method) => null);
    }

    public function key(): string
    {
        return 'actor-reference-copies-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $found = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, StaticCall::class) as $call) {
            $isReferenceOf = $call->class instanceof Name
                && $call->class->toString() === ActorReference::class
                && $call->name instanceof Identifier
                && $call->name->toString() === 'of'
                && $call->getArgs() !== [];

            if ($isReferenceOf && in_array(ActorReference::class, $this->types->typesOf($call->getArgs()[0]->value), true)) {
                $found[] = ['line' => $call->getStartLine()];
            }
        }

        return $found;
    }
}
