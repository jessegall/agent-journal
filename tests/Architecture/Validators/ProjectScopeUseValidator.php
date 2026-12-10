<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Where a file lifts the project scope: "lift" for each withoutGlobalScope(ProjectScope::class) call and "across" for
 * each acrossProjects() call. The test judges them against the files that may.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ProjectScopeUseValidator extends ArchitectureValidator
{
    public const string LIFT = 'lift';

    public const string ACROSS = 'across';

    public function key(): string
    {
        return 'project-scope-use:1';
    }

    public function collect(ParsedFile $file): array
    {
        $calls = [
            ...NodeIndex::findInstanceOf($file->statements, MethodCall::class),
            ...NodeIndex::findInstanceOf($file->statements, NullsafeMethodCall::class),
        ];
        $uses = [];

        foreach ($calls as $call) {
            if (! $call->name instanceof Identifier) {
                continue;
            }

            if ($call->name->toString() === 'acrossProjects' && $call->args === []) {
                $uses[self::ACROSS] = self::ACROSS;
            }

            if ($call->name->toString() === 'withoutGlobalScope' && self::liftsProjectScope($call->args)) {
                $uses[self::LIFT] = self::LIFT;
            }
        }

        return array_values($uses);
    }

    public function message(): string
    {
        return 'Lift the project scope only through acrossProjects() or inProject().';
    }

    /**
     * @param  array<array-key, mixed>  $arguments
     */
    private static function liftsProjectScope(array $arguments): bool
    {
        $first = $arguments[0] ?? null;

        return $first instanceof Arg
            && $first->value instanceof ClassConstFetch
            && $first->value->class instanceof Name
            && $first->value->class->getLast() === 'ProjectScope';
    }
}
