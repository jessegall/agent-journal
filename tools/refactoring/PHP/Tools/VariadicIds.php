<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use App\Deprecated\Support\IdList;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\VariadicIdParameter;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what VariadicIdsTest finds: a method's ids become array|string ...$ids, read flattened through IdList::flatten.
 * It first moves ids that are not last to the end, in every declaration and call of that method name. What it cannot
 * do safely is named on the error output for a hand fix.
 */
final class VariadicIds extends RefactorTool
{
    private const string IDLIST_NAMESPACE = 'App\\Support';

    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->moveIdsLast(...),
            $this->makeVariadic(...),
        ];
    }

    /**
     * Moves the ids of each method whose declarations all agree to the end of its parameters and of its calls.
     */
    private function moveIdsLast(CodebaseTree $tree): void
    {
        $moves = $this->movesOf($tree);

        if ($moves === []) {
            return;
        }

        foreach ($moves as $name => $move) {
            foreach (self::declarationsNamed($tree, $name) as [$file, $method]) {
                $this->moveParameter($method, $move);
                $file->markChanged();
            }
        }

        $words = array_map(static fn (string $name) => "{$name}(", array_keys($moves));
        $isMoved = static fn (CallLike $call): bool => self::isNamedCall($call, $moves);

        foreach ($tree->nodesOf(CallLike::class, $words, $isMoved) as [$file, $call]) {
            if ($this->moveArgument($file, $call, $moves[self::callName($call)])) {
                $file->markChanged();
            }
        }
    }

    /**
     * Makes each remaining list of ids variadic and reads it flattened in the method's body.
     */
    private function makeVariadic(CodebaseTree $tree): void
    {
        foreach (self::faultyMethods($tree) as [$file, $method]) {
            $faults = VariadicIdParameter::faultsOf($method);
            $reason = self::handReason($method, $faults);
            $line = $faults[0]->getStartLine();

            if ($reason !== null) {
                fwrite(STDERR, "{$file->path}: {$method->name->toString()} line {$line}: {$reason}\n");

                continue;
            }

            $this->makeParameterVariadic($file, $method, $faults[0]);
            $file->markChanged();
        }
    }

    /**
     * Where the ids stand and how many parameters there are, by the name of each method whose ids move to the end.
     *
     * @return array<string, array{index: int, count: int}>
     */
    private function movesOf(CodebaseTree $tree): array
    {
        $shapes = [];

        foreach (self::faultyMethods($tree) as [, $method]) {
            $shapes[$method->name->toString()] = self::shapeOf($method);
        }

        $names = array_keys($shapes);
        $words = array_map(static fn (string $name) => "function {$name}(", $names);

        if ($words === []) {
            return [];
        }

        $isCandidate = static fn (Stmt\ClassMethod|Stmt\Function_ $method): bool => in_array($method->name->toString(), $names, true);

        foreach ($this->methodsAndFunctions($tree, $words, $isCandidate) as [, $method]) {
            $name = $method->name->toString();

            if (($shapes[$name] ?? null) !== self::shapeOf($method)) {
                $shapes[$name] = null;
            }
        }

        $movable = array_filter($shapes, static fn (array|null $shape) => $shape !== null && $shape['index'] < $shape['count'] - 1);

        return $movable;
    }

    /**
     * Every method and function declaration whose code holds one of the words.
     *
     * @param  list<string>  $words
     * @param  callable(Stmt\ClassMethod|Stmt\Function_): bool  $isWanted
     * @return list<array{TreeFile, Stmt\ClassMethod|Stmt\Function_}>
     */
    private function methodsAndFunctions(CodebaseTree $tree, array $words, callable $isWanted): array
    {
        $found = [];

        foreach ($tree->nodesOf(Stmt\ClassMethod::class, $words, $isWanted) as $pair) {
            $found[] = $pair;
        }

        foreach ($tree->nodesOf(Stmt\Function_::class, $words) as $pair) {
            if ($isWanted($pair[1])) {
                $found[] = $pair;
            }
        }

        return $found;
    }

    /**
     * @return list<array{TreeFile, Stmt\ClassMethod|Stmt\Function_}>
     */
    private static function declarationsNamed(CodebaseTree $tree, string $name): array
    {
        $found = [];
        $isNamed = static fn (Stmt\ClassMethod|Stmt\Function_ $method): bool => $method->name->toString() === $name
            && count(VariadicIdParameter::faultsOf($method)) === 1;

        foreach ($tree->nodesOf(Stmt\ClassMethod::class, "function {$name}(", $isNamed) as $pair) {
            $found[] = $pair;
        }

        foreach ($tree->nodesOf(Stmt\Function_::class, "function {$name}(", $isNamed) as $pair) {
            $found[] = $pair;
        }

        return $found;
    }

    /**
     * Every method or function that declares a list of ids the wrong way.
     *
     * @return list<array{TreeFile, Stmt\ClassMethod|Stmt\Function_}>
     */
    private static function faultyMethods(CodebaseTree $tree): array
    {
        $words = [
            'ids',
            'Ids',
        ];
        $hasFault = static fn (Stmt\ClassMethod|Stmt\Function_ $method): bool => VariadicIdParameter::faultsOf($method) !== [];
        $found = [];

        foreach ($tree->nodesOf(Stmt\ClassMethod::class, $words, $hasFault) as $pair) {
            $found[] = $pair;
        }

        foreach ($tree->nodesOf(Stmt\Function_::class, $words, $hasFault) as $pair) {
            $found[] = $pair;
        }

        return $found;
    }

    /**
     * Where the method's one plain wrong list of ids stands among its parameters; null when it has none, or more.
     *
     * @return array{index: int, count: int}|null
     */
    private static function shapeOf(Stmt\ClassMethod|Stmt\Function_ $method): array|null
    {
        $faults = VariadicIdParameter::faultsOf($method);
        $isScope = array_any($method->attrGroups, self::isScopeGroup(...));
        $isPlain = count($faults) === 1 && ! $isScope && ! $faults[0]->byRef && $faults[0]->default === null
            && ! str_contains(VariadicIdParameter::typeOf($faults[0]), 'null');

        if (! $isPlain) {
            return null;
        }

        return [
            'index' => (int) array_search($faults[0], $method->params, true),
            'count' => count($method->params),
        ];
    }

    private static function isScopeGroup(Node\AttributeGroup $group): bool
    {
        return array_any($group->attrs, static fn (Node\Attribute $attribute) => $attribute->name->getLast() === 'Scope');
    }

    /**
     * @param  array{index: int, count: int}  $move
     */
    private function moveParameter(Stmt\ClassMethod|Stmt\Function_ $method, array $move): void
    {
        $parameters = $method->params;
        $ids = array_splice($parameters, $move['index'], 1);
        $method->params = [
            ...$parameters,
            ...$ids,
        ];
    }

    /**
     * @param  array<string, array{index: int, count: int}>  $moves
     */
    private static function isNamedCall(CallLike $call, array $moves): bool
    {
        $isCall = $call instanceof Expr\MethodCall || $call instanceof Expr\NullsafeMethodCall || $call instanceof Expr\StaticCall;

        return $isCall && ! $call->isFirstClassCallable() && isset($moves[self::callName($call)]);
    }

    private static function callName(CallLike $call): string
    {
        $isCall = $call instanceof Expr\MethodCall || $call instanceof Expr\NullsafeMethodCall || $call instanceof Expr\StaticCall;

        if ($isCall && $call->name instanceof Identifier) {
            return $call->name->toString();
        }

        return '';
    }

    /**
     * Moves the call's ids argument to the end; answers whether it did, and names a call it cannot move for a hand fix.
     *
     * @param  array{index: int, count: int}  $move
     */
    private function moveArgument(TreeFile $file, CallLike $call, array $move): bool
    {
        $arguments = $call->getArgs();
        $name = self::callName($call);
        $line = $call->getStartLine();
        $isPlain = ! array_any($arguments, static fn (Arg $argument) => $argument->name !== null || $argument->unpack);

        if (! $isPlain) {
            fwrite(STDERR, "{$file->path}: call of {$name} line {$line}: named or spread\n");

            return false;
        }

        if (count($arguments) <= $move['index']) {
            return false;
        }

        if (count($arguments) !== $move['count']) {
            fwrite(STDERR, "{$file->path}: call of {$name} line {$line}: leaves out an argument\n");

            return false;
        }

        $ids = array_splice($arguments, $move['index'], 1);
        $call->args = [
            ...$arguments,
            ...$ids,
        ];

        return true;
    }

    /**
     * Why the parameter needs a hand fix; null when the tool can rewrite it.
     *
     * @param  list<Param>  $faults
     */
    private static function handReason(Stmt\ClassMethod|Stmt\Function_ $method, array $faults): string|null
    {
        $parameter = $faults[0];
        $last = $method->params[count($method->params) - 1];

        return match (true) {
            count($faults) > 1 => 'it takes more than one list of ids',
            $last !== $parameter => 'its ids are not its last parameter',
            str_contains(VariadicIdParameter::typeOf($parameter), 'null') => 'its ids may be null',
            $parameter->byRef => 'its ids are taken by reference',
            $parameter->default !== null => 'its ids have a default',
            default => null,
        };
    }

    private function makeParameterVariadic(TreeFile $file, Stmt\ClassMethod|Stmt\Function_ $method, Param $parameter): void
    {
        $name = VariadicIdParameter::nameOf($parameter);
        $parameter->variadic = true;
        $parameter->type = new UnionType([new Identifier('array'), new Identifier('string')]);

        $this->renameInComment($method, $name);

        $uses = self::usesIn($method, $name);

        if ($uses === []) {
            return;
        }

        $flatName = 'flat'.ucfirst($name);

        foreach ($uses as $use) {
            $use->name = $flatName;
        }

        $flatten = new Expr\StaticCall(new Name('IdList'), 'flatten', [new Arg(new Variable($name))]);
        $assignment = new Stmt\Expression(new Expr\Assign(new Variable($flatName), $flatten));
        $method->stmts = [
            $assignment,
            ...$method->stmts,
        ];

        if ($file->namespaceNode()?->name?->toString() !== self::IDLIST_NAMESPACE) {
            $file->import(IdList::class);
        }
    }

    /**
     * Names the parameter variadic in the method's doc comment.
     */
    private function renameInComment(Stmt\ClassMethod|Stmt\Function_ $method, string $name): void
    {
        $comment = $method->getDocComment();

        if ($comment === null) {
            return;
        }

        $text = $comment->getText();
        $pattern = '/@param(\s+)(\S+)(\s+)\$'.preg_quote($name, '/').'\b/';
        $changed = preg_replace($pattern, "@param\$1string|list<string>\$3...\${$name}", $text, 1);

        if ($changed !== null && $changed !== $text) {
            $method->setDocComment(new Doc($changed));
        }
    }

    /**
     * Each read of the parameter in the method's body.
     *
     * @return list<Variable>
     */
    private static function usesIn(Stmt\ClassMethod|Stmt\Function_ $method, string $name): array
    {
        if ($method->stmts === null || $method->stmts === []) {
            return [];
        }

        $isUse = static fn (Node $node): bool => $node instanceof Variable && $node->name === $name;

        return array_values(TreeFile::findIn($method->stmts, $isUse));
    }

    // ----------[ Tests ]----------

    /**
     * The variadic-ids tool on small fixture trees: a last list of ids becomes variadic and read flattened, ids that
     * are not last move to the end with their calls, and ids it cannot rewrite safely stay as they are.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A last list of ids becomes variadic and is flattened in the body',
                        new VariadicIds(),
                        ['tests/Deprecated/Fixtures/RefactorTools/VariadicIds/Roster.php'],
                    ),
                    new ToolFixtureCase(
                        'Ids that are not last move to the end of the declaration and of its calls',
                        new VariadicIds(),
                        ['tests/Deprecated/Fixtures/RefactorTools/VariadicIds/Finder.php'],
                    ),
                    new ToolFixtureCase(
                        'Ids the tool cannot rewrite safely stay as they are',
                        new VariadicIds(),
                        ['tests/Deprecated/Fixtures/RefactorTools/VariadicIds/Handwork.php'],
                    ),
                ];
            }
        };
    }
}
