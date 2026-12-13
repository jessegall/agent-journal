<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\States\Enums\HookType;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Support\ScanCache\NodeIndex;

/**
 * The hook handlers of a state or behavior that break the naming: a method named for a hook type (onToolRequested)
 * that takes a hook call but carries no #[Hook] attribute, and a marked method not named on<Type> for its type.
 */
final class HookHandlerReader
{
    /**
     * Each unmarked hook handler of the statements, with the hook type case its name stands for.
     *
     * @param  array<Node>  $statements
     * @return list<array{0: ClassMethod, 1: string}>
     */
    public static function unmarkedIn(array $statements): array
    {
        $unmarked = [];

        foreach (NodeIndex::findInstanceOf($statements, ClassMethod::class) as $method) {
            $case = self::caseOf($method);

            if ($case !== '' && ! self::isMarked($method)) {
                $unmarked[] = [
                    $method,
                    $case,
                ];
            }
        }

        return $unmarked;
    }

    /**
     * Each method marked #[Hook(HookType::X)] that is not named onX, with the case its attribute names.
     *
     * @param  array<Node>  $statements
     * @return list<array{0: ClassMethod, 1: string}>
     */
    public static function misnamedIn(array $statements): array
    {
        $misnamed = [];

        foreach (NodeIndex::findInstanceOf($statements, ClassMethod::class) as $method) {
            $case = self::markedCaseOf($method);

            if ($case !== '' && $method->name->toString() !== "on{$case}") {
                $misnamed[] = [
                    $method,
                    $case,
                ];
            }
        }

        return $misnamed;
    }

    /**
     * The hook type case the method's #[Hook] attribute names; empty when it carries none.
     */
    private static function markedCaseOf(ClassMethod $method): string
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $type = $attribute->args[0]->value ?? null;
                $isHook = $attribute->name->getLast() === 'Hook' && $type instanceof ClassConstFetch;

                if ($isHook && $type->name instanceof Identifier) {
                    return $type->name->toString();
                }
            }
        }

        return '';
    }

    /**
     * The hook type case the method's name stands for when it takes a hook call; empty otherwise.
     */
    private static function caseOf(ClassMethod $method): string
    {
        $name = $method->name->toString();
        $type = $method->params[0]->type ?? null;
        $takesHookCall = $type instanceof Name && $type->getLast() === 'HookCall';

        foreach (HookType::cases() as $case) {
            if ($takesHookCall && $name === "on{$case->name}") {
                return $case->name;
            }
        }

        return '';
    }

    /**
     * Whether the method carries a #[Hook] attribute.
     */
    private static function isMarked(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Hook') {
                    return true;
                }
            }
        }

        return false;
    }
}
