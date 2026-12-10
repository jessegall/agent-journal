<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Actors\ActorReference;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Every ActorReference::of given a value declared to be an ActorReference: a reference passed to it only comes back as
 * a copy of itself, so the reference is used as it is.
 *
 * @extends ArchitectureValidator<array{line: int}>
 */
final readonly class ActorReferenceCopyScan extends ArchitectureValidator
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

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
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
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a reference given to of is found whether a variable or a commands dispatcher and an actor passes', ['tests/Fixtures/ActorReferenceCopies/ActorReferenceCopy.php'], [['line' => 18], ['line' => 26]])];
    }
}
