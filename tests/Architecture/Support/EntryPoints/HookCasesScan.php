<?php

declare(strict_types=1);

namespace Tests\Architecture\Support\EntryPoints;

use App\Deprecated\Drivers\Hooks\Enums\HookEvent;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Identifier;
use PhpParser\Node\MatchArm;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/** @extends ArchitectureValidator<string> */
final readonly class HookCasesScan extends ArchitectureValidator
{
    public function key(): string
    {
        return self::class;
    }

    /** @return list<string> */
    public function collect(ParsedFile $file): array
    {
        $reader = NodeIndex::findFirst(
            $file->statements,
            fn ($node) => $node instanceof ClassMethod && $node->name->toString() === 'callFor',
        );

        if (! $reader instanceof ClassMethod) {
            return [];
        }

        $events = [];

        foreach (NodeIndex::findInstanceOf($reader, MatchArm::class) as $arm) {
            if ($arm->body instanceof Throw_) {
                continue;
            }

            foreach ($arm->conds ?? [] as $condition) {
                if ($condition instanceof ClassConstFetch
                    && $condition->class instanceof Name
                    && $condition->class->toString() === HookEvent::class
                    && $condition->name instanceof Identifier) {
                    $events[] = $condition->name->toString();
                }
            }
        }

        return array_values(array_unique($events));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
