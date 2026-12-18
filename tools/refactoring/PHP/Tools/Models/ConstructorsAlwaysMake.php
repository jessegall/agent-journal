<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt;
use PhpParser\Node\UnionType;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\ConstructorShapeScan;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what ConstructorAlwaysMakesTest finds: makes each model constructor save plainly and give back its record,
 * drops the insert trait once no call is left, and lists each caller, which must ask first, and each shape it cannot
 * rewrite.
 */
final class ConstructorsAlwaysMake extends RefactorTool
{
    /**
     * The trait that held insertIfAbsent.
     */
    private const string INSERTS_ABSENT_RECORDS = 'App\\Support\\Eloquent\\Concerns\\InsertsAbsentRecords';

    /**
     * The changed constructors, as "Class::method" => the name of the relation API method that calls it.
     *
     * @var array<string, string>
     */
    private array $constructors = [];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->rewriteConstructors(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function rewriteConstructors(CodebaseTree $tree): void
    {
        $this->constructors = $this->constructorsFound($tree);

        $words = [
            self::INSERTS_ABSENT_RECORDS,
            ...array_map(static fn (string $key) => substr($key, strpos($key, '::') + 2), array_keys($this->constructors)),
            ...array_values($this->constructors),
        ];

        foreach ($tree->files(array_values(array_unique($words))) as $file) {
            foreach ($file->nodesOf(Stmt\Class_::class) as $class) {
                $this->rewriteClass($file, $class);
            }

            $this->listCallers($file);
        }
    }

    /**
     * The constructors of the tree's model files that may make no row, as "Class::method" => the relation API method.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, string>
     */
    private function constructorsFound(CodebaseTree $tree): array
    {
        $scan = new ConstructorShapeScan();
        $found = [];

        foreach ($tree->files('static function') as $file) {
            if (! str_contains($file->path, '/Models/')) {
                continue;
            }

            foreach ($scan->collect(ParsedFile::fromCode($file->path, $file->committedCode())) as $fault) {
                $short = class_basename($fault['class']);

                $found["{$fault['class']}::{$fault['method']}"] = "create{$short}";
            }
        }

        return $found;
    }

    // ----------[ Constructors ]----------

    /**
     * @param  TreeFile  $file
     * @param  Stmt\Class_  $class
     * @return void
     */
    private function rewriteClass(TreeFile $file, Stmt\Class_ $class): void
    {
        foreach (Option::fromValue($class->namespacedName) as $fullName) {
            $name = $fullName->toString();

            foreach ($class->getMethods() as $method) {
                if (isset($this->constructors["{$name}::{$method->name}"])) {
                    $this->rewriteConstructor($file, $name, $method);
                }
            }
        }

        $this->dropTrait($file, $class);
    }

    /**
     * @param  TreeFile  $file
     * @param  string  $class
     * @param  Stmt\ClassMethod  $method
     * @return void
     */
    private function rewriteConstructor(TreeFile $file, string $class, Stmt\ClassMethod $method): void
    {
        $save = method_exists($class, 'saveAndAssert') ? 'saveAndAssert' : 'save';
        $givesOption = in_array(Option::class, self::typeNamesOf($method->returnType), true);

        $this->makeGiveRecord($file, $method);

        $statements = new NodeFinder()->findInstanceOf($method->stmts ?? [], Stmt::class);
        $holders = array_filter($statements, self::holdsInsertIfAbsent(...));

        foreach (array_reverse($holders) as $statement) {
            $replacement = self::replacementOf($statement, $save);

            if ($replacement === null) {
                self::note($file, "line {$statement->getStartLine()}: rewrite the insertIfAbsent of {$method->name}");

                continue;
            }

            self::replaceStatement($statement, $replacement);
        }

        if ($givesOption) {
            self::unwrapSomes($method);
        }

        foreach (TreeFile::findIn($method->stmts ?? [], self::isStaticReadOfClass(...)) as $read) {
            self::note($file, "line {$read->getStartLine()}: {$method->name} reads its table; let the caller ask");
        }

        $file->markChanged();
    }

    /**
     * Makes the return type the class itself for a constructor that could give back null or an option, and drops its
     * return tag; a constructor that answers yes or no is left for hand work.
     *
     * @param  TreeFile  $file
     * @param  Stmt\ClassMethod  $method
     * @return void
     */
    private function makeGiveRecord(TreeFile $file, Stmt\ClassMethod $method): void
    {
        $names = self::typeNamesOf($method->returnType);

        if (in_array('bool', $names, true)) {
            self::note($file, "line {$method->getStartLine()}: {$method->name} answers yes or no; make it give the row");

            return;
        }

        $givesNothing = in_array('null', $names, true) || in_array(Option::class, $names, true);

        if (! $givesNothing || $method->returnType === null) {
            return;
        }

        $method->returnType = new Name('self');

        $comment = $method->getDocComment();

        if ($comment === null) {
            return;
        }

        $kept = DocumentationComment::withoutReturn($comment->getText());
        $others = array_values(array_filter($method->getComments(), static fn ($each) => $each !== $comment));

        $method->setAttribute('comments', $kept === null ? $others : [
            ...$others,
            new Doc($kept),
        ]);
    }

    /**
     * The statements that take the place of one holding insertIfAbsent: the call alone, an if that gives back nothing
     * when the key is taken, or an if whose body runs only on an insert. Null for any other shape.
     *
     * @param  Stmt  $statement
     * @param  string  $save
     * @return list<Stmt>|null
     */
    private static function replacementOf(Stmt $statement, string $save): array|null
    {
        if ($statement instanceof Stmt\Expression && self::isInsertIfAbsent($statement->expr)) {
            return [
                self::saveOf($statement->expr, $save),
            ];
        }

        if (! $statement instanceof Stmt\If_ || $statement->elseifs !== [] || $statement->else !== null) {
            return null;
        }

        $condition = $statement->cond;
        $body = array_values($statement->stmts);

        if ($condition instanceof Expr\BooleanNot && self::isInsertIfAbsent($condition->expr)) {
            return self::refusalReplacementOf($condition->expr, $body, $save);
        }

        if (self::isInsertIfAbsent($condition) && $body !== []) {
            return [
                self::saveOf($condition, $save),
                ...$body,
            ];
        }

        return null;
    }

    /**
     * The save that takes the place of an if that gives back nothing when the key is taken; null when its body does
     * more than that.
     *
     * @param  Expr\MethodCall  $call
     * @param  list<Stmt>  $body
     * @param  string  $save
     * @return list<Stmt>|null
     */
    private static function refusalReplacementOf(Expr\MethodCall $call, array $body, string $save): array|null
    {
        if (! self::givesBackNothing($body)) {
            return null;
        }

        return [
            self::saveOf($call, $save),
        ];
    }

    /**
     * Puts the statements where the old one stood among the statements of its parent.
     *
     * @param  Stmt  $old
     * @param  list<Stmt>  $new
     */
    private static function replaceStatement(Stmt $old, array $new): void
    {
        $parent = $old->getAttribute('parent');

        foreach ($new as $statement) {
            $statement->setAttribute('parent', $parent);
        }

        $position = array_search($old, $parent->stmts, true);

        if ($position !== false) {
            array_splice($parent->stmts, (int) $position, 1, $new);
        }
    }

    /**
     * Each "return new Some($record)" of a constructor that gave back an option, made "return $record".
     */
    private static function unwrapSomes(Stmt\ClassMethod $method): void
    {
        foreach (new NodeFinder()->findInstanceOf($method->stmts ?? [], Stmt\Return_::class) as $return) {
            $value = $return->expr;
            $isSome = $value instanceof Expr\New_ && $value->class instanceof Name && $value->class->getLast() === 'Some';
            $record = $isSome ? ($value->args[0] ?? null) : null;

            if ($record instanceof Node\Arg) {
                $return->expr = $record->value;
            }
        }
    }

    // ----------[ Trait ]----------

    /**
     * Drops the InsertsAbsentRecords trait from a class that no longer calls insertIfAbsent.
     */
    private function dropTrait(TreeFile $file, Stmt\Class_ $class): void
    {
        if (TreeFile::findIn($class->stmts, self::isInsertIfAbsent(...)) !== []) {
            return;
        }

        foreach ($class->getTraitUses() as $use) {
            $traits = array_map(CodebaseTree::resolvedNameOf(...), $use->traits);

            if ($traits === [self::INSERTS_ABSENT_RECORDS]) {
                $class->stmts = array_values(array_filter($class->stmts, static fn (Stmt $each) => $each !== $use));

                $file->markChanged();

                return;
            }
        }
    }

    // ----------[ Callers ]----------

    /**
     * Lists each call of a changed constructor, by its class or through its parent's create method, for hand work.
     */
    private function listCallers(TreeFile $file): void
    {
        $apiNames = array_flip($this->constructors);

        foreach (new NodeFinder()->findInstanceOf($file->statements, Expr\CallLike::class) as $call) {
            foreach (self::callNameOf($call) as $method) {
                $isConstructor = $call instanceof Expr\StaticCall && $this->isChangedConstructor($call, $method);
                $isApiCall = $call instanceof Expr\MethodCall && isset($apiNames[$method]);

                if ($isConstructor || $isApiCall) {
                    self::note($file, "line {$call->getStartLine()}: {$method}() now always makes the row; ask has... first where it may be there");
                }
            }
        }
    }

    /**
     * Whether the static call calls a constructor the tool changed, by its class.
     */
    private function isChangedConstructor(Expr\StaticCall $call, string $method): bool
    {
        if (! $call->class instanceof Name) {
            return false;
        }

        $class = CodebaseTree::resolvedNameOf($call->class);

        return isset($this->constructors["{$class}::{$method}"]);
    }

    /**
     * The name of a static or method call written as a plain name; none for any other call.
     *
     * @param  Node  $node
     * @return Option<string>
     */
    private static function callNameOf(Node $node): Option
    {
        if (($node instanceof Expr\StaticCall || $node instanceof Expr\MethodCall) && $node->name instanceof Identifier) {
            return new Some($node->name->toString());
        }

        return new None();
    }

    // ----------[ Shapes ]----------

    /**
     * @param  Stmt  $statement
     * @return bool
     */
    private static function holdsInsertIfAbsent(Stmt $statement): bool
    {
        return ! $statement instanceof Stmt\ClassMethod
            && TreeFile::findIn(self::directChildrenOf($statement), self::isInsertIfAbsent(...)) !== [];
    }

    /**
     * The statement's own expressions: its condition or expression, never the statements nested in it.
     *
     * @param  Stmt  $statement
     * @return list<Node>
     */
    private static function directChildrenOf(Stmt $statement): array
    {
        return match (true) {
            $statement instanceof Stmt\If_ => [$statement->cond],
            $statement instanceof Stmt\Expression, $statement instanceof Stmt\Return_ => array_filter([$statement->expr]),
            default => [],
        };
    }

    /**
     * @param  Node  $node
     *
     * @phpstan-assert-if-true Expr\MethodCall $node
     *
     * @return bool
     */
    private static function isInsertIfAbsent(Node $node): bool
    {
        return $node instanceof Expr\MethodCall
            && $node->name instanceof Identifier
            && $node->name->toString() === 'insertIfAbsent';
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isStaticReadOfClass(Node $node): bool
    {
        return $node instanceof Expr\StaticCall
            && $node->class instanceof Name
            && $node->class->isSpecialClassName()
            && $node->name instanceof Identifier
            && in_array($node->name->toString(), ['query', 'firstOrCreate', 'firstOrNew', 'updateOrCreate'], true);
    }

    /**
     * Whether the statements only give back null or an empty option.
     *
     * @param  list<Stmt>  $statements
     * @return bool
     */
    private static function givesBackNothing(array $statements): bool
    {
        $return = $statements[0] ?? null;

        if (count($statements) !== 1 || ! $return instanceof Stmt\Return_) {
            return false;
        }

        $value = $return->expr;
        $isNull = $value instanceof Expr\ConstFetch && $value->name->toLowerString() === 'null';

        $isNone = $value instanceof Expr\StaticCall && $value->class instanceof Name
            && CodebaseTree::resolvedNameOf($value->class) === None::class;

        return $value === null || $isNull || $isNone;
    }

    /**
     * @param  Expr\MethodCall  $call
     * @param  string  $save
     * @return Stmt\Expression
     */
    private static function saveOf(Expr\MethodCall $call, string $save): Stmt\Expression
    {
        return new Stmt\Expression(new Expr\MethodCall($call->var, $save));
    }

    /**
     * @param  Node|null  $type
     * @return list<string>
     */
    private static function typeNamesOf(Node|null $type = null): array
    {
        return match (true) {
            $type instanceof NullableType => [
                'null',
                ...self::typeNamesOf($type->type),
            ],
            $type instanceof UnionType => array_merge(...array_map(self::typeNamesOf(...), $type->types)),
            $type instanceof Name => [CodebaseTree::resolvedNameOf($type)],
            $type instanceof Identifier => [$type->toString()],
            default => [],
        };
    }

    /**
     * @param  TreeFile  $file
     * @param  string  $message
     * @return void
     */
    private static function note(TreeFile $file, string $message): void
    {
        fwrite(STDERR, "{$file->path}: {$message}\n");
    }

    // ----------[ Tests ]----------

    /**
     * The constructors tool on a model with one constructor that may give back no row; nothing is written.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a constructor that could give back null saves plainly and a constructor that always makes its row keeps its body',
                        new ConstructorsAlwaysMake(),
                        [
                            'tests/Fixtures/RefactorTools/ConstructorsAlwaysMake/Models/Reservation.php',
                        ],
                    ),
                ];
            }
        };
    }
}
