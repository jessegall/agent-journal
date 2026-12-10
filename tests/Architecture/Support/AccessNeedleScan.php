<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Agents\Enums\AccessType;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/** @extends ArchitectureValidator<int> */
final readonly class AccessNeedleScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'access-needle-2';
    }

    public function collect(ParsedFile $file): array
    {
        $lines = [];

        foreach (NodeIndex::findInstanceOf($file->statements, FuncCall::class) as $call) {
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
                return [new FixtureCase('access questions go through the gate', ['tests/Fixtures/PolicyAccess'], [15, 21]), new FixtureCase('the scan finds access case needles and ignores other membership validations', ['tests/Fixtures/PolicyAccess'], [15, 21])];
            }
        };
    }
}
