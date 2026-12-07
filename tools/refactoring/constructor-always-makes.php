<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use PhpOption\None;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Support\ConstructorShapeScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ScanCache;
use Tools\Refactoring\DocumentationComment;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

/**
 * Makes each model constructor ConstructorAlwaysMakesTest finds save plainly and give back its record, drops the
 * insert trait once no call is left, and lists each caller, which must ask first, and each shape it cannot rewrite.
 *
 *   php tools/refactoring/constructor-always-makes.php app domain
 *   php tools/refactoring/constructor-always-makes.php --apply app domain
 */
final class ConstructorRewriter extends RefactoringTool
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

    /**
     * The statements this tool rewrote, by object id, so the trait stays while any call it could not rewrite is left.
     *
     * @var array<int, true>
     */
    private array $rewrittenStatements = [];

    public function __construct()
    {
        $folders = [
            app_path(),
            ...DomainFileReader::domainCode(),
        ];

        foreach (ScanCache::findingsInFolders(new ConstructorShapeScan(), $folders) as $path => $faults) {
            if (! str_contains($path, '/Models/')) {
                continue;
            }

            foreach ($faults as $fault) {
                $short = class_basename($fault['class']);
                $this->constructors["{$fault['class']}::{$fault['method']}"] = "create{$short}";
            }
        }
    }

    protected function editsOf(ParsedFile $file): array
    {
        $edits = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Stmt\Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            foreach ($class->getMethods() as $method) {
                if (isset($this->constructors["{$name}::{$method->name}"])) {
                    array_push($edits, ...$this->constructorEdits($file, $name, $method));
                }
            }

            array_push($edits, ...$this->traitEdits($file, $class));
        }

        $this->listCallers($file);

        return $edits;
    }

    // ----------[ Constructors ]----------

    /**
     * @return list<SourceEdit>
     */
    private function constructorEdits(ParsedFile $file, string $class, Stmt\ClassMethod $method): array
    {
        $save = method_exists($class, 'saveAndAssert') ? 'saveAndAssert' : 'save';
        $givesOption = in_array('PhpOption\Option', self::typeNamesOf($method->returnType), true);
        $edits = [...$this->returnTypeEdits($file, $method)];

        /** @var list<Stmt> $holding */
        $holding = new NodeFinder()->find($method->stmts ?? [], self::holdsInsertIfAbsent(...));

        foreach ($holding as $statement) {
            $edit = self::statementEdit($file, $statement, $save);

            if ($edit === null) {
                $this->leaveForHand($file, "line {$statement->getStartLine()}: rewrite the insertIfAbsent of {$method->name}");

                continue;
            }

            $edits[] = $edit;
            $this->rewrittenStatements[spl_object_id($statement)] = true;
        }

        if ($givesOption) {
            array_push($edits, ...self::someEdits($method));
        }

        foreach (new NodeFinder()->find($method->stmts ?? [], self::isStaticReadOfClass(...)) as $read) {
            $this->leaveForHand($file, "line {$read->getStartLine()}: {$method->name} reads its table; let the caller ask");
        }

        return $edits;
    }

    /**
     * The return type made the class itself, for a constructor that could give back null or an option; a yes or no
     * is left for hand work.
     *
     * @return list<SourceEdit>
     */
    private function returnTypeEdits(ParsedFile $file, Stmt\ClassMethod $method): array
    {
        $names = self::typeNamesOf($method->returnType);
        $givesNothing = in_array('null', $names, true) || in_array('PhpOption\Option', $names, true);

        if (in_array('bool', $names, true)) {
            $this->leaveForHand($file, "line {$method->getStartLine()}: {$method->name} answers yes or no; make it give the row");

            return [];
        }

        if (! $givesNothing || $method->returnType === null) {
            return [];
        }

        $edits = [SourceEdit::replacing($method->returnType, 'self')];
        $comment = $method->getDocComment();

        if ($comment === null) {
            return $edits;
        }

        $kept = DocumentationComment::withoutReturn($comment->getText());
        $edits[] = $kept === null
            ? SourceEdit::removingLinesOf($file->code, new Stmt\Nop([
                'startFilePos' => $comment->getStartFilePos(),
                'endFilePos' => $comment->getEndFilePos(),
            ]))
            : SourceEdit::between($comment->getStartFilePos(), $comment->getEndFilePos() + 1, $kept);

        return $edits;
    }

    /**
     * The edit that turns one statement holding insertIfAbsent into a plain save: the call alone, an if that gives
     * back nothing when the key is taken, or an if whose body runs only on an insert. Null for any other shape.
     */
    private static function statementEdit(ParsedFile $file, Stmt $statement, string $save): SourceEdit|null
    {
        $printer = new Standard();

        if ($statement instanceof Stmt\Expression && self::isInsertIfAbsent($statement->expr)) {
            /** @var Expr\MethodCall $call */
            $call = $statement->expr;

            return SourceEdit::replacing($statement, $printer->prettyPrint([self::saveOf($call, $save)]));
        }

        if (! $statement instanceof Stmt\If_ || $statement->elseifs !== [] || $statement->else !== null) {
            return null;
        }

        $condition = $statement->cond;
        $isRefusal = $condition instanceof Expr\BooleanNot && self::isInsertIfAbsent($condition->expr);

        if ($isRefusal && self::givesBackNothing(array_values($statement->stmts))) {
            /** @var Expr\MethodCall $call */
            $call = $condition->expr;

            return SourceEdit::replacing($statement, $printer->prettyPrint([self::saveOf($call, $save)]));
        }

        if (self::isInsertIfAbsent($condition) && $statement->stmts !== []) {
            /** @var Expr\MethodCall $condition */
            $first = $statement->stmts[0];
            $last = $statement->stmts[count($statement->stmts) - 1];
            $body = substr($file->code, $first->getStartFilePos(), $last->getEndFilePos() - $first->getStartFilePos() + 1);
            $saved = $printer->prettyPrint([self::saveOf($condition, $save)]);

            return SourceEdit::replacing($statement, "{$saved}\n\n        {$body}");
        }

        return null;
    }

    /**
     * Each "return new Some($record)" of a constructor that gave back an option, made "return $record".
     *
     * @return list<SourceEdit>
     */
    private static function someEdits(Stmt\ClassMethod $method): array
    {
        $edits = [];

        foreach (new NodeFinder()->findInstanceOf($method->stmts ?? [], Stmt\Return_::class) as $return) {
            $value = $return->expr;

            if ($value instanceof Expr\New_ && $value->class instanceof Node\Name && class_basename($value->class->toString()) === 'Some') {
                $record = $value->args[0] ?? null;
                $edits[] = SourceEdit::replacing($value, $record instanceof Node\Arg ? new Standard()->prettyPrintExpr($record->value) : '');
            }
        }

        return $edits;
    }

    // ----------[ Trait ]----------

    /**
     * The edits that drop the InsertsAbsentRecords trait and its import from a class that no longer calls it.
     *
     * @return list<SourceEdit>
     */
    private function traitEdits(ParsedFile $file, Stmt\Class_ $class): array
    {
        $kept = array_filter(new NodeFinder()->find($class->stmts, self::isInsertIfAbsent(...)), $this->isKept(...));

        if ($kept !== []) {
            return [];
        }

        foreach ($class->getTraitUses() as $use) {
            $traits = array_map(static fn (Node\Name $trait) => $trait->toString(), $use->traits);

            if ($traits === [self::INSERTS_ABSENT_RECORDS]) {
                return [
                    SourceEdit::removingMember($file->code, $use),
                    ...$this->unusedImportEdits($file, self::INSERTS_ABSENT_RECORDS, [$use]),
                ];
            }
        }

        return [];
    }

    /**
     * Whether the call stays after this run: the statement that holds it was not rewritten.
     */
    private function isKept(Node $call): bool
    {
        $statement = $call->getAttribute('parent');

        while ($statement !== null && ! $statement instanceof Stmt) {
            $statement = $statement->getAttribute('parent');
        }

        return $statement === null || ! isset($this->rewrittenStatements[spl_object_id($statement)]);
    }

    // ----------[ Callers ]----------

    /**
     * Lists each call of a changed constructor, by its class or through its parent's create method, for hand work.
     */
    private function listCallers(ParsedFile $file): void
    {
        $apiNames = array_flip($this->constructors);

        foreach (new NodeFinder()->find($file->statements, self::isNamedCall(...)) as $call) {
            /** @var Expr\StaticCall|Expr\MethodCall $call */
            $method = $call->name instanceof Node\Identifier ? $call->name->toString() : '';
            $class = $call instanceof Expr\StaticCall && $call->class instanceof Node\Name ? $call->class->toString() : '';
            $constructor = $this->constructors["{$class}::{$method}"] ?? null;
            $isApiCall = $call instanceof Expr\MethodCall && isset($apiNames[$method]);

            if ($constructor !== null || $isApiCall) {
                $this->leaveForHand($file, "line {$call->getStartLine()}: {$method}() now always makes the row; ask has... first where it may be there");
            }
        }
    }

    private static function isNamedCall(Node $node): bool
    {
        return ($node instanceof Expr\StaticCall || $node instanceof Expr\MethodCall) && $node->name instanceof Node\Identifier;
    }

    // ----------[ Shapes ]----------

    private static function holdsInsertIfAbsent(Node $node): bool
    {
        return $node instanceof Stmt
            && ! $node instanceof Stmt\ClassMethod
            && new NodeFinder()->findFirst(self::directChildrenOf($node), self::isInsertIfAbsent(...)) !== null;
    }

    /**
     * The statement's own expressions: its condition or expression, never the statements nested in it.
     *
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

    private static function isInsertIfAbsent(Node $node): bool
    {
        return $node instanceof Expr\MethodCall
            && $node->name instanceof Node\Identifier
            && $node->name->toString() === 'insertIfAbsent';
    }

    private static function isStaticReadOfClass(Node $node): bool
    {
        return $node instanceof Expr\StaticCall
            && $node->class instanceof Node\Name
            && $node->class->isSpecialClassName()
            && $node->name instanceof Node\Identifier
            && in_array($node->name->toString(), ['query', 'firstOrCreate', 'firstOrNew', 'updateOrCreate'], true);
    }

    /**
     * Whether the statements only give back null or an empty option.
     *
     * @param  list<Stmt>  $statements
     */
    private static function givesBackNothing(array $statements): bool
    {
        $return = $statements[0] ?? null;

        if (count($statements) !== 1 || ! $return instanceof Stmt\Return_) {
            return false;
        }

        $value = $return->expr;
        $isNull = $value instanceof Expr\ConstFetch && $value->name->toLowerString() === 'null';
        $isNone = $value instanceof Expr\StaticCall && $value->class instanceof Node\Name && $value->class->toString() === None::class;

        return $value === null || $isNull || $isNone;
    }

    private static function saveOf(Expr\MethodCall $call, string $save): Stmt\Expression
    {
        return new Stmt\Expression(new Expr\MethodCall($call->var, $save));
    }

    /**
     * @return list<string>
     */
    private static function typeNamesOf(Node|null $type): array
    {
        return match (true) {
            $type instanceof Node\NullableType => [
                'null',
                ...self::typeNamesOf($type->type),
            ],
            $type instanceof Node\UnionType => array_merge(...array_map(self::typeNamesOf(...), $type->types)),
            $type instanceof Node\Name, $type instanceof Node\Identifier => [$type->toString()],
            default => [],
        };
    }
}

exit(new ConstructorRewriter()->run($_SERVER['argv'] ?? []));
