<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use Illuminate\Container\Container;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\Cast\Bool_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Validators\CodeStyle\NamedIfScan;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\IfQuestionAssertion;
use Tools\Refactoring\PHP\Support\IfQuestionName;
use Tools\Refactoring\PHP\Support\IfQuestionScope;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what NamedIfTest finds. A run without a plan prints one JSON line for each if or elseif condition that asks
 * more than one question, with the name it would give; a run given those lines with --list=<plan file> names each
 * condition by the name the reviewed plan holds: the condition moves into a private method that answers it.
 *
 * @phpstan-type Question array{file: string, line: int, start: int, condition: string, name: string, negated: bool, review?: string, argumentTypes?: array<string, string>}
 */
final class IfConditionNamer extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  array<string, array<int, Question>>  $accepted  the reviewed plan, by file path and start position
     */
    public function __construct(private readonly array $accepted = []) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $accepted = [];

        foreach ($arguments as $line) {
            $entry = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

            $accepted[$entry['file']][$entry['start']] = $entry;
        }

        return new self($accepted);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->accepted === [] ? $this->printPlan(...) : $this->applyPlan(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function printPlan(CodebaseTree $tree): void
    {
        foreach (self::unnamedConditions($tree, 'if') as [$file, $condition]) {
            $text = self::textOf($file, $condition);
            $scope = IfQuestionScope::for($condition);
            $suggestion = IfQuestionName::for($condition);
            $name = $suggestion['name'];

            $review = match (true) {
                $scope === null => new Some('Extract by hand. This condition depends on its local scope or has an unknown parameter type.'),
                $name->isEmpty() => new Some('Choose a name for the question.'),
                ! self::isAvailableName($name->get(), $scope->class) => new Some('Choose a name absent from this class and its parents.'),
                default => new None(),
            };

            $entry = [
                'file' => $file->path,
                'line' => $condition->getStartLine(),
                'start' => $condition->getStartFilePos(),
                'condition' => $text,
            ];

            foreach ($name as $suggested) {
                $entry['name'] = $suggested;
            }

            $entry['negated'] = $suggestion['negated'];

            foreach ($review as $note) {
                $entry['review'] = $note;
            }

            echo json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
        }
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function applyPlan(CodebaseTree $tree): void
    {
        $planned = [];

        foreach ($this->accepted as $entries) {
            foreach ($entries as $entry) {
                $planned[] = $entry['condition'];
            }
        }

        $added = [];
        $names = [];

        foreach (self::unnamedConditions($tree, $planned) as [$file, $condition]) {
            $entry = $this->accepted[$file->path][$condition->getStartFilePos()] ?? null;

            if ($entry !== null) {
                $this->name($file, $condition, $entry, $names);
            }
        }
    }

    /**
     * Moves the condition into a question method named as the plan says, or says why it cannot.
     *
     * @param  TreeFile  $file
     * @param  Expr  $condition
     * @param  Question  $entry
     * @param  array<string, array{string, bool, bool, array<string, string>}>  $names  how each added method is defined
     * @return void
     */
    private function name(TreeFile $file, Expr $condition, array $entry, array &$names): void
    {
        $scope = IfQuestionScope::for($condition, $entry['argumentTypes'] ?? []);
        $line = $entry['line'];

        if ($entry['condition'] !== self::textOf($file, $condition) || $scope === null) {
            fwrite(STDERR, "{$file->path}: line {$line}: the condition changed or needs its local scope\n");

            return;
        }

        $chosen = Option::fromArraysText($entry, 'name');

        if ($chosen->isEmpty()) {
            fwrite(STDERR, "{$file->path}: line {$line}: choose a question name in the plan\n");

            return;
        }

        $name = $chosen->get();

        $key = $scope->class->namespacedName?->toString().'|'.strtolower($name);

        $definition = [
            $entry['condition'],
            $entry['negated'],
            $scope->isStatic,
            $scope->parameters,
        ];

        $previous = $names[$key] ?? null;

        if (! self::isAvailableName($name, $scope->class) && $previous === null || $previous !== null && $previous !== $definition) {
            fwrite(STDERR, "{$file->path}: line {$line}: choose an unused valid method name instead of {$name}\n");

            return;
        }

        $parent = $condition->getAttribute('parent');
        $call = self::callOf($name, $scope);

        $parent->cond = $entry['negated'] ? new BooleanNot($call) : $call;

        if ($previous === null) {
            $names[$key] = $definition;

            $scope->class->stmts[] = self::methodOf($condition, $scope, $entry);
        }

        $file->markChanged();
    }

    /**
     * The if and elseif conditions of the files that hold the words, that ask more than one question or ask it without
     * a name.
     *
     * @param  CodebaseTree  $tree
     * @param  string|list<string>  $mentioning
     * @return list<array{TreeFile, Expr}>
     */
    private static function unnamedConditions(CodebaseTree $tree, string|array $mentioning): array
    {
        $found = [];

        foreach ($tree->files($mentioning) as $file) {
            foreach ([
                ...$file->nodesOf(Stmt\If_::class),
                ...$file->nodesOf(Stmt\ElseIf_::class),
            ] as $statement) {
                if (! NamedIfScan::isNamedQuestion($statement->cond)) {
                    $found[] = [
                        $file,
                        $statement->cond,
                    ];
                }
            }
        }

        return $found;
    }

    /**
     * @param  TreeFile  $file
     * @param  Expr  $condition
     * @return string
     */
    private static function textOf(TreeFile $file, Expr $condition): string
    {
        $start = $condition->getStartFilePos();

        return substr($file->code, $start, $condition->getEndFilePos() + 1 - $start);
    }

    /**
     * @param  string  $name
     * @param  ClassLike  $class
     * @return bool
     */
    private static function isAvailableName(string $name, ClassLike $class): bool
    {
        if (preg_match('/^[a-z][A-Za-z0-9]*$/D', $name) !== 1 || $class->getMethod($name) !== null) {
            return false;
        }

        $className = $class->namespacedName?->toString();

        return $className === null || ! Reflector::exists($className) || ! Reflector::of($className)->hasMethod($name);
    }

    /**
     * @param  string  $name
     * @param  IfQuestionScope  $scope
     * @return Expr
     */
    private static function callOf(string $name, IfQuestionScope $scope): Expr
    {
        $arguments = array_map(static fn (string $variable) => new Arg(new Variable($variable)), array_keys($scope->parameters));

        if ($scope->isStatic) {
            return new StaticCall(new Name('self'), $name, $arguments);
        }

        return new MethodCall(new Variable('this'), $name, $arguments);
    }

    /**
     * The private method that answers the condition as a question.
     *
     * @param  Expr  $condition
     * @param  IfQuestionScope  $scope
     * @param  Question  $entry
     * @return ClassMethod
     */
    private static function methodOf(Expr $condition, IfQuestionScope $scope, array $entry): ClassMethod
    {
        $parameters = [];
        $parameterTags = [];
        $defaults = self::nullableDefaults($scope->parameters);

        foreach ($scope->parameters as $variable => $type) {
            $native = self::nativeParameterType($type);
            $parameter = new Param(new Variable($variable), isset($defaults[$variable]) ? new ConstFetch(new Name('null')) : null);

            $parameter->type = new Identifier($native);

            $parameters[] = $parameter;

            $documented = IfQuestionAssertion::documentedType($type);

            if ($documented !== $native) {
                $parameterTags[] = '@param  '.$documented.'  $'.$variable;
            }
        }

        $question = $entry['negated'] && $condition instanceof BooleanNot ? $condition->expr : $condition;
        $inverse = $entry['negated'] && ! $condition instanceof BooleanNot;

        $result = match (true) {
            $inverse => self::oppositeOf($question),
            self::returnsBoolean($question) => $question,
            default => new Bool_($question),
        };

        $flags = Modifiers::PRIVATE | ($scope->isStatic ? Modifiers::STATIC : 0);

        $method = new ClassMethod($entry['name'], [
            'flags' => $flags,
            'params' => $parameters,
            'returnType' => new Identifier('bool'),
            'stmts' => [
                new Return_($result),
            ],
        ]);

        $tags = [
            ...$parameterTags,
            ...IfQuestionAssertion::for($question, $inverse),
        ];

        if ($tags !== []) {
            $method->setDocComment(new Doc("/**\n * ".implode("\n * ", $tags)."\n */"));
        }

        return $method;
    }

    /**
     * @param  string  $type
     * @return string
     */
    private static function nativeParameterType(string $type): string
    {
        if (in_array('resource', explode('|', ltrim($type, '?')), true)) {
            return 'mixed';
        }

        return $type;
    }

    /**
     * @param  Expr  $expression
     * @return Expr
     */
    private static function oppositeOf(Expr $expression): Expr
    {
        return match (true) {
            $expression instanceof BooleanNot => $expression->expr,
            $expression instanceof BinaryOp\Identical => new BinaryOp\NotIdentical($expression->left, $expression->right),
            $expression instanceof BinaryOp\NotIdentical => new BinaryOp\Identical($expression->left, $expression->right),
            $expression instanceof BinaryOp\Equal => new BinaryOp\NotEqual($expression->left, $expression->right),
            $expression instanceof BinaryOp\NotEqual => new BinaryOp\Equal($expression->left, $expression->right),
            $expression instanceof BinaryOp\Smaller, $expression instanceof BinaryOp\SmallerOrEqual,
            $expression instanceof BinaryOp\Greater, $expression instanceof BinaryOp\GreaterOrEqual => new BinaryOp\Identical($expression, new ConstFetch(new Name('false'))),
            $expression instanceof BinaryOp\BooleanAnd => new BinaryOp\BooleanOr(
                self::oppositeOf($expression->left),
                self::oppositeOf($expression->right),
            ),
            $expression instanceof BinaryOp\BooleanOr => new BinaryOp\BooleanAnd(
                self::oppositeOf($expression->left),
                self::oppositeOf($expression->right),
            ),
            default => new BooleanNot($expression),
        };
    }

    /**
     * @param  array<string, string>  $parameters
     * @return array<string, string>
     */
    private static function nullableDefaults(array $parameters): array
    {
        $defaults = [];

        foreach (array_reverse($parameters, true) as $name => $type) {
            if (! str_starts_with($type, '?') && ! in_array('null', explode('|', $type), true)) {
                break;
            }

            $defaults[$name] = ' = null';
        }

        return $defaults;
    }

    /**
     * @param  Expr  $expression
     * @return bool
     */
    private static function returnsBoolean(Expr $expression): bool
    {
        if ($expression instanceof BinaryOp) {
            $sigils = [
                '===',
                '!==',
                '==',
                '!=',
                '<',
                '>',
                '<=',
                '>=',
                '&&',
                '||',
                'and',
                'or',
                'xor',
            ];

            return in_array($expression->getOperatorSigil(), $sigils, true);
        }

        if ($expression instanceof Expr\FuncCall && $expression->name instanceof Name) {
            $name = $expression->name->getLast();

            $booleans = [
                'str_starts_with',
                'str_ends_with',
                'str_contains',
                'in_array',
                'array_key_exists',
                'file_exists',
                'method_exists',
                'class_exists',
                'interface_exists',
                'trait_exists',
            ];

            return str_starts_with($name, 'is_') || str_starts_with($name, 'ctype_') || in_array($name, $booleans, true);
        }

        return $expression instanceof Expr\Instanceof_ || $expression instanceof Expr\Isset_
            || $expression instanceof Expr\Empty_ || $expression instanceof BooleanNot;
    }

    // ----------[ Tests ]----------

    /**
     * The tool in its two runs on a class with a joined condition and a named one: without a plan it prints a line for
     * the joined condition only, and given a reviewed plan it moves that condition into a private question method;
     * nothing is written.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            private const string FIXTURE = 'tests/Fixtures/RefactorTools/NameIfConditions/Release.php';

            private const string CONDITION = '$version !== null && ! ctype_digit($version)';

            public function test_a_run_without_a_plan_prints_only_the_condition_that_asks_more_than_one_question(): void
            {
                $path = (string) realpath(base_path(self::FIXTURE));
                $code = (string) file_get_contents($path);
                $start = (int) strpos($code, self::CONDITION);
                $tree = new CodebaseTree([$path]);

                ob_start();

                new IfConditionNamer()->run($tree, new Committer(false), new Container());

                $printed = (string) ob_get_clean();

                $lines = array_values(array_filter(explode("\n", $printed)));

                $this->assertCount(1, $lines);

                $entry = json_decode($lines[0], true);

                $this->assertSame($path, $entry['file']);
                $this->assertSame(self::CONDITION, $entry['condition']);
                $this->assertSame($start, $entry['start']);
                $this->assertSame(substr_count(substr($code, 0, $start), "\n") + 1, $entry['line']);
                $this->assertSame([], $tree->touchedFiles());
            }

            public function test_a_reviewed_plan_moves_the_condition_into_a_private_question_method(): void
            {
                $path = (string) realpath(base_path(self::FIXTURE));
                $code = (string) file_get_contents($path);

                $entry = [
                    'file' => $path,
                    'line' => substr_count(substr($code, 0, (int) strpos($code, self::CONDITION)), "\n") + 1,
                    'start' => (int) strpos($code, self::CONDITION),
                    'condition' => self::CONDITION,
                    'name' => 'isValidVersion',
                    'negated' => false,
                ];

                $tree = new CodebaseTree([$path]);

                IfConditionNamer::fromArguments([json_encode($entry, JSON_THROW_ON_ERROR)])->run($tree, new Committer(false), new Container());

                $file = $tree->touchedFiles()[0];
                $committed = $file->committedCode();

                $this->assertStringContainsString('if ($this->isValidVersion($version))', $committed);
                $this->assertStringContainsString('private function isValidVersion(', $committed);
                $this->assertStringContainsString('): bool', $committed);
                $this->assertStringContainsString('if ($version === null)', $committed);
                $this->assertSame($code, $file->code);
            }

            public function test_a_plan_whose_condition_no_longer_matches_changes_nothing(): void
            {
                $path = (string) realpath(base_path(self::FIXTURE));
                $code = (string) file_get_contents($path);

                $entry = [
                    'file' => $path,
                    'line' => 1,
                    'start' => (int) strpos($code, self::CONDITION),
                    'condition' => '$version !== null',
                    'name' => 'isValidVersion',
                    'negated' => false,
                ];

                $tree = new CodebaseTree([$path]);

                IfConditionNamer::fromArguments([json_encode($entry, JSON_THROW_ON_ERROR)])->run($tree, new Committer(false), new Container());

                $this->assertSame([], $tree->touchedFiles());
            }
        };
    }
}
