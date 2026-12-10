<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Actors\ActorReference;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\MatchArm;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Case_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Finds where code chooses behaviour by the kind of actor: an actor class's stored type compared or matched on, a call
 * of a removed identity-category function, and a use of a removed role or actor attribute. Each finding is the file and
 * line with what was found.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ActorCategoryScan extends ArchitectureValidator
{
    /**
     * The functions that once asked what kind of actor called.
     */
    private const array REMOVED_CALLS = ['requireUser', 'requireAgent', 'isJournalActor', 'isSignedIn', 'isMainAgent'];

    private const array CATEGORY_CALLS = ['isagent', 'isuser', 'isjournal', 'isagentof'];

    private const array REFERENCE_COMPARISONS = ['fromtext', 'isagent', 'isuser', 'isjournal'];

    /**
     * The types that once carried a role or an actor requirement.
     */
    private const array REMOVED_NAMES = [
        'App\\Agents\\Enums\\AgentRole',
        'App\\Bus\\Attributes\\RequiresActor',
        'App\\Bus\\Attributes\\AllowsEngine',
    ];

    public function key(): string
    {
        return 'actor-categories-2';
    }

    /**
     * @return list<string>
     */
    public function collect(ParsedFile $file): array
    {
        if (! self::canNameActorCategory($file->code)) {
            return [];
        }

        $results = [];

        foreach (NodeIndex::find($file->statements, self::choosesByActorType(...)) as $node) {
            $results[] = self::at($file, $node, 'chooses behaviour by the stored type of an actor class');
        }

        foreach ($this->choicesByPredicate($file) as $node) {
            $results[] = self::at($file, $node, 'chooses behaviour by an actor category predicate');
        }

        foreach (NodeIndex::find($file->statements, self::callsRemovedFunction(...)) as $node) {
            $results[] = self::at($file, $node, 'calls a removed identity-category function');
        }

        foreach (NodeIndex::find($file->statements, self::namesRemovedType(...)) as $node) {
            $results[] = self::at($file, $node, 'names a removed role or actor attribute');
        }

        return $results;
    }

    private static function canNameActorCategory(string $code): bool
    {
        $names = ['storedType', 'AgentRole', 'RequiresActor', 'AllowsEngine'];
        $names = [...$names, ...self::REMOVED_CALLS, ...self::CATEGORY_CALLS];

        return array_any($names, fn (string $name) => stripos($code, $name) !== false);
    }

    private static function choosesByActorType(Node $node): bool
    {
        $isComparison = $node instanceof BinaryOp\Identical
            || $node instanceof BinaryOp\NotIdentical
            || $node instanceof BinaryOp\Equal
            || $node instanceof BinaryOp\NotEqual;

        if ($isComparison) {
            return (self::isActorTypeCase($node->left) || self::isActorTypeCase($node->right))
                && ! self::comparesReferenceType($node);
        }

        if ($node instanceof MatchArm) {
            return array_any($node->conds ?? [], self::isActorTypeCase(...));
        }

        return $node instanceof Case_ && $node->cond !== null && self::isActorTypeCase($node->cond);
    }

    private static function comparesReferenceType(Node $node): bool
    {
        $method = DeclaredTypeReader::enclosing($node, ClassMethod::class);
        $class = DeclaredTypeReader::enclosing($node, Class_::class);

        return $class?->namespacedName?->toString() === ActorReference::class
            && $method !== null
            && in_array($method->name->toLowerString(), self::REFERENCE_COMPARISONS, true);
    }

    /** @return iterable<MethodCall|NullsafeMethodCall> */
    private function choicesByPredicate(ParsedFile $file): iterable
    {
        /** @var list<If_|ElseIf_|Expr\Ternary> $branches */
        $branches = NodeIndex::find($file->statements, self::isBranch(...));

        foreach ($branches as $branch) {
            /** @var list<MethodCall|NullsafeMethodCall> $calls */
            $calls = NodeIndex::find($branch->cond, self::isCategoryCall(...));

            foreach ($calls as $call) {
                if ($call->name instanceof Identifier
                    && ($call->name->toLowerString() !== 'isagentof' || self::isPermissionBranch($branch))) {
                    yield $call;
                }
            }
        }
    }

    private static function isBranch(Node $node): bool
    {
        return $node instanceof If_ || $node instanceof ElseIf_ || $node instanceof Expr\Ternary;
    }

    private static function isCategoryCall(Node $node): bool
    {
        return ($node instanceof MethodCall || $node instanceof NullsafeMethodCall)
            && $node->name instanceof Identifier
            && in_array($node->name->toLowerString(), self::CATEGORY_CALLS, true);
    }

    private static function isPermissionBranch(If_|ElseIf_|Expr\Ternary $branch): bool
    {
        if ($branch instanceof Expr\Ternary) {
            return self::isPermissionOutcome($branch->if) || self::isPermissionOutcome($branch->else);
        }

        foreach ($branch->stmts as $statement) {
            if ($statement instanceof Return_ && self::isPermissionOutcome($statement->expr)) {
                return true;
            }

            if ($statement instanceof Node\Stmt\Expression && $statement->expr instanceof Expr\Throw_) {
                return true;
            }
        }

        return false;
    }

    private static function isPermissionOutcome(Expr|null $outcome = null): bool
    {
        return $outcome instanceof Expr\Throw_
            || ($outcome instanceof Expr\ConstFetch && in_array($outcome->name->toLowerString(), ['true', 'false'], true));
    }

    private static function isActorTypeCase(Node $node): bool
    {
        return $node instanceof StaticCall
            && $node->name instanceof Identifier
            && $node->name->toString() === 'storedType';
    }

    private static function callsRemovedFunction(Node $node): bool
    {
        $isCall = $node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall;

        return $isCall
            && $node->name instanceof Identifier
            && in_array($node->name->toString(), self::REMOVED_CALLS, true);
    }

    private static function namesRemovedType(Node $node): bool
    {
        return $node instanceof Name && in_array($node->toString(), self::REMOVED_NAMES, true);
    }

    private static function at(ParsedFile $file, Node $node, string $what): string
    {
        return "{$file->path}:{$node->getStartLine()} {$what}";
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('the scan finds a choice on the agent type', ['tests/Fixtures/Architecture/ActorCategory/AgentOnlyGreeting.php'], ['tests/Fixtures/Architecture/ActorCategory/AgentOnlyGreeting.php:17 chooses behaviour by the stored type of an actor class']), new FixtureCase('the scan finds predicates that choose behaviour and leaves identity matching', ['tests/Fixtures/Architecture/ActorCategory/ActorChoice.php'], ['tests/Fixtures/Architecture/ActorCategory/ActorChoice.php:13 chooses behaviour by an actor category predicate', 'tests/Fixtures/Architecture/ActorCategory/ActorChoice.php:17 chooses behaviour by an actor category predicate', 'tests/Fixtures/Architecture/ActorCategory/ActorChoice.php:21 chooses behaviour by an actor category predicate', 'tests/Fixtures/Architecture/ActorCategory/ActorChoice.php:26 chooses behaviour by an actor category predicate'])];
    }
}
