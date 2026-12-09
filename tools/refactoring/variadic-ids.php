<?php

declare(strict_types=1);

use App\Support\IdList;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tests\Architecture\Support\VariadicIdParameter;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

require __DIR__.'/../../vendor/autoload.php';

/**
 * Fixes what VariadicIdsTest finds: a method's ids become array|string ...$ids, read flattened through IdList::flatten.
 * With --moves it first moves ids that are not last to the end, in every declaration and call of that method name.
 * What it cannot do safely is listed for a hand fix.
 *
 *   php tools/refactoring/variadic-ids.php [--apply] --moves app domain tests, then without --moves
 */
final class VariadicIdsFixer extends RefactoringTool
{
    /**
     * Where the ids stand and how many parameters there are, by the name of each method whose ids move to the end.
     *
     * @var array<string, array{index: int, count: int}>
     */
    private array $moves = [];

    /**
     * @param  list<string>  $paths
     * @param  bool  $isMoving  whether this run only moves ids to the end, leaving the rest to the next run
     */
    public function __construct(array $paths, private readonly bool $isMoving)
    {
        $declarations = [];
        $finder = new NodeFinder();

        foreach (self::phpFilesUnder($paths) as $path) {
            $parsed = ParsedFile::fromPath($path);

            foreach ($finder->find($parsed->statements, self::isMethod(...)) as $method) {
                if ($method instanceof Stmt\ClassMethod || $method instanceof Stmt\Function_) {
                    $declarations[$method->name->toString()][] = self::shapeOf($method);
                }
            }
        }

        foreach ($declarations as $name => $shapes) {
            $first = $shapes[0];
            $isMovable = $first !== null && $first['index'] < $first['count'] - 1;

            foreach ($shapes as $shape) {
                $isMovable = $isMovable && $shape === $first;
            }

            if ($isMovable) {
                $this->moves[$name] = $first;
            }
        }
    }

    protected function editsOf(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $edits = $this->isMoving ? $this->callEdits($file) : [];

        foreach ($finder->find($file->statements, self::isMethod(...)) as $method) {
            if (! $method instanceof Stmt\ClassMethod && ! $method instanceof Stmt\Function_) {
                continue;
            }

            $faults = VariadicIdParameter::faultsOf($method);

            if ($faults === []) {
                continue;
            }

            $parameter = $faults[0];
            $name = $method->name->toString();

            if (count($faults) === 1 && isset($this->moves[$name])) {
                $edits = $this->isMoving ? [
                    ...$edits,
                    ...$this->movedMethodEdits($file, $method, $parameter),
                ] : $edits;

                continue;
            }

            if ($this->isMoving) {
                continue;
            }

            $reason = $this->handReason($method, $parameter, $faults);

            if ($reason !== null) {
                $this->leaveForHand($file, "{$method->name->toString()} line {$parameter->getStartLine()}: {$reason}");

                continue;
            }

            $edits = [
                ...$edits,
                ...$this->methodEdits($file, $method, $parameter),
            ];
        }

        $isFlattening = array_any($edits, static fn (SourceEdit $edit) => str_contains($edit->text, 'IdList::flatten('));

        if ($isFlattening) {
            $edits = [
                ...$edits,
                ...$this->importEdits($file, IdList::class),
            ];
        }

        return $edits;
    }

    /**
     * Where the method's one wrong list of ids stands among its parameters; null when it has none, or more than one.
     *
     * @return array{index: int, count: int}|null
     */
    private static function shapeOf(Stmt\ClassMethod|Stmt\Function_ $method): array|null
    {
        $faults = VariadicIdParameter::faultsOf($method);
        $isScope = array_any($method->attrGroups, self::isScopeGroup(...));
        $isPlain = count($faults) === 1 && ! $isScope && ! $faults[0]->byRef
            && ! str_contains(VariadicIdParameter::typeOf($faults[0]), 'null');

        if (! $isPlain) {
            return null;
        }

        $index = array_search($faults[0], $method->params, true);

        return [
            'index' => (int) $index,
            'count' => count($method->params),
        ];
    }

    /**
     * The edits that move the ids of each call of a moved method to the end of its arguments.
     *
     * @return list<SourceEdit>
     */
    private function callEdits(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $edits = [];

        foreach ($finder->find($file->statements, self::isCall(...)) as $call) {
            if (! $call instanceof Node\Expr\MethodCall && ! $call instanceof Node\Expr\NullsafeMethodCall
                && ! $call instanceof Node\Expr\StaticCall) {
                continue;
            }

            $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';
            $move = $this->moves[$name] ?? null;

            if ($move === null || $call->isFirstClassCallable()) {
                continue;
            }

            $edit = $this->movedCallEdit($file, $call, $move);

            if ($edit === null) {
                continue;
            }

            $isNested = array_any($edits, static fn (SourceEdit $other) => $other->overlaps($edit));

            if ($isNested) {
                $this->leaveForHand($file, "call of {$name} line {$call->getStartLine()}: inside another moved call");

                continue;
            }

            $edits[] = $edit;
        }

        return $edits;
    }

    /**
     * @param  array{index: int, count: int}  $move
     */
    private function movedCallEdit(
        ParsedFile $file,
        Node\Expr\MethodCall|Node\Expr\NullsafeMethodCall|Node\Expr\StaticCall $call,
        array $move,
    ): SourceEdit|null {
        $arguments = $call->getArgs();
        $isPlain = count($arguments) === count($call->args)
            && ! array_any($arguments, static fn (Node\Arg $argument) => $argument->name !== null || $argument->unpack);

        if (! $isPlain) {
            $this->leaveForHand($file, "call of {$call->name->toString()} line {$call->getStartLine()}: named or spread");

            return null;
        }

        if (count($arguments) <= $move['index']) {
            return null;
        }

        if (count($arguments) !== $move['count']) {
            $this->leaveForHand($file, "call of {$call->name->toString()} line {$call->getStartLine()}: leaves out an argument");

            return null;
        }

        $texts = array_map(static fn (Node\Arg $argument) => self::codeOf($file, $argument), $arguments);
        $ids = array_splice($texts, $move['index'], 1);
        $ordered = [
            ...$texts,
            ...$ids,
        ];

        return SourceEdit::between(
            $arguments[0]->getStartFilePos(),
            $arguments[count($arguments) - 1]->getEndFilePos() + 1,
            self::joined($file, $arguments, $ordered),
        );
    }

    /**
     * The edit that moves the method's ids to the end of its parameters; the next run makes them variadic.
     *
     * @return list<SourceEdit>
     */
    private function movedMethodEdits(ParsedFile $file, Stmt\ClassMethod|Stmt\Function_ $method, Param $parameter): array
    {
        $texts = [];

        foreach ($method->params as $each) {
            if ($each !== $parameter) {
                $texts[] = self::codeOf($file, $each);
            }
        }

        $texts[] = self::codeOf($file, $parameter);
        $parameters = $method->params;

        return [SourceEdit::between(
            $parameters[0]->getStartFilePos(),
            $parameters[count($parameters) - 1]->getEndFilePos() + 1,
            self::joined($file, $parameters, $texts),
        )];
    }

    /**
     * The nodes' new texts, joined the way the old ones were: on one line, or one to a line.
     *
     * @param  list<Node>  $nodes
     * @param  list<string>  $texts
     */
    private static function joined(ParsedFile $file, array $nodes, array $texts): string
    {
        $between = substr($file->code, $nodes[0]->getEndFilePos() + 1, $nodes[1]->getStartFilePos() - $nodes[0]->getEndFilePos() - 1);

        return implode(str_contains($between, "\n") ? $between : ', ', $texts);
    }

    private static function codeOf(ParsedFile $file, Node $node): string
    {
        return substr($file->code, $node->getStartFilePos(), $node->getEndFilePos() - $node->getStartFilePos() + 1);
    }

    private static function isScopeGroup(Node\AttributeGroup $group): bool
    {
        return array_any($group->attrs, static fn (Node\Attribute $attribute) => $attribute->name->getLast() === 'Scope');
    }

    private static function isCall(Node $node): bool
    {
        return $node instanceof Node\Expr\MethodCall || $node instanceof Node\Expr\NullsafeMethodCall
            || $node instanceof Node\Expr\StaticCall;
    }

    /**
     * Why the parameter needs a hand fix; null when the tool can rewrite it.
     *
     * @param  list<Param>  $faults
     */
    private function handReason(Stmt\ClassMethod|Stmt\Function_ $method, Param $parameter, array $faults): string|null
    {
        $last = $method->params[count($method->params) - 1];

        return match (true) {
            count($faults) > 1 => 'it takes more than one list of ids',
            $last !== $parameter => 'its ids are not its last parameter',
            str_contains(VariadicIdParameter::typeOf($parameter), 'null') => 'its ids may be null',
            $parameter->byRef => 'its ids are taken by reference',
            default => null,
        };
    }

    /**
     * @return list<SourceEdit>
     */
    private function methodEdits(ParsedFile $file, Stmt\ClassMethod|Stmt\Function_ $method, Param $parameter): array
    {
        $name = VariadicIdParameter::nameOf($parameter);
        $edits = [SourceEdit::replacing($parameter, "array|string ...\${$name}")];

        return [
            ...$edits,
            ...$this->bodyAndCommentEdits($file, $method, $name),
        ];
    }

    /**
     * The edits that name the ids variadic in the doc comment and read them flattened in the body.
     *
     * @return list<SourceEdit>
     */
    private function bodyAndCommentEdits(ParsedFile $file, Stmt\ClassMethod|Stmt\Function_ $method, string $name): array
    {
        $edits = [];
        $commentEdit = $this->commentEdit($method, $name);

        if ($commentEdit !== null) {
            $edits[] = $commentEdit;
        }

        $uses = $this->usesIn($method, $name);

        if ($uses === []) {
            return $edits;
        }

        $flatName = 'flat'.ucfirst($name);

        foreach ($uses as $use) {
            $edits[] = SourceEdit::replacing($use, "\${$flatName}");
        }

        $first = $method->stmts[0];
        $indent = $this->indentOf($file->code, $first->getStartFilePos());
        $edits[] = SourceEdit::inserting(
            $this->lineStartOf($file->code, $first),
            "{$indent}\${$flatName} = IdList::flatten(\${$name});\n\n",
        );

        return $edits;
    }

    /**
     * The edit that names the parameter variadic in the method's doc comment; null when the comment has no tag for it.
     */
    private function commentEdit(Stmt\ClassMethod|Stmt\Function_ $method, string $name): SourceEdit|null
    {
        $comment = $method->getDocComment();

        if ($comment === null) {
            return null;
        }

        $text = $comment->getText();
        $pattern = '/@param(\s+)(\S+)(\s+)\$'.preg_quote($name, '/').'\b/';
        $changed = preg_replace($pattern, "@param\$1string|list<string>\$3...\${$name}", $text, 1);

        if ($changed === null || $changed === $text) {
            return null;
        }

        return SourceEdit::between($comment->getStartFilePos(), $comment->getEndFilePos() + 1, $changed);
    }

    /**
     * Each read of the parameter in the method's body.
     *
     * @return list<Variable>
     */
    private function usesIn(Stmt\ClassMethod|Stmt\Function_ $method, string $name): array
    {
        if ($method->stmts === null || $method->stmts === []) {
            return [];
        }

        $finder = new NodeFinder();
        $variables = $finder->findInstanceOf($method->stmts, Variable::class);

        return array_values(array_filter($variables, static fn (Variable $variable) => $variable->name === $name));
    }

    private function indentOf(string $code, int $position): string
    {
        $lineStart = strrpos(substr($code, 0, $position), "\n");
        $start = $lineStart === false ? 0 : $lineStart + 1;

        return substr($code, $start, $position - $start);
    }

    private function lineStartOf(string $code, Node $statement): int
    {
        $comments = $statement->getComments();
        $position = $comments === [] ? $statement->getStartFilePos() : $comments[0]->getStartFilePos();
        $lineStart = strrpos(substr($code, 0, $position), "\n");

        if ($lineStart === false) {
            return 0;
        }

        return $lineStart + 1;
    }

    private static function isMethod(Node $node): bool
    {
        return $node instanceof Stmt\ClassMethod || $node instanceof Stmt\Function_;
    }
}

$paths = array_values(array_filter(array_slice($argv, 1), static fn (string $argument) => ! str_starts_with($argument, '--')));

exit(new VariadicIdsFixer($paths, in_array('--moves', $argv, true))->run($argv));
