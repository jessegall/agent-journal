<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Tests;

use App\Engine\Options\Option;
use Closure;
use Illuminate\Support\Str;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\ConstExprEvaluator;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\UnionType;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Steps\MoveClassesStep;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\ClassNameWriter;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\FailureSkipper;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use UnexpectedValueException;

/**
 * Turns the architecture tests that only ask a rule what it finds into the rule itself: a test that asserts the project
 * keeps a rule registers the validator, and a test of what a rule finds on fixture files becomes a fixture case. A test
 * class left with no test is deleted; a test it cannot convert is printed on stderr as `<file>::<method><TAB><why>`.
 */
final class TestValidatorMover extends RefactorTool implements FailureSkipper
{
    /**
     * The nesting of an expression or support call the tool follows before it refuses.
     */
    private const int MAX_DEPTH = 12;

    /**
     * The folder the test fixtures live in: a fixture case names files under it.
     */
    private const string FIXTURES = 'tests/Fixtures';

    /**
     * The attributes of a node that say how the printer writes it; every other attribute belongs to the test's file.
     */
    private const array KEPT_ATTRIBUTES = [
        'kind',
        'rawValue',
        'docLabel',
        'docIndentation',
    ];

    /**
     * The rules that gained fixture cases, by class, with the file that asked.
     *
     * @var array<string, string>
     */
    private array $withCases = [];

    /**
     * The test classes left with tests the tool cannot fold into a rule, to move to the machinery tests: old class
     * name to new.
     *
     * @var array<string, string>
     */
    private array $machineryMoves = [];

    // ----------[ Steps ]----------

    /**
     * @param  class-string  $testerClass  the class whose VALIDATORS and FACT_SCANS lists name the rules
     * @param  string  $testsFolder  the folder of the architecture tests, relative to the project
     * @param  string  $testsNamespace  the namespace those tests declare
     */
    public function __construct(
        private readonly string $testerClass = CodeValidatorRegistry::class,
        private readonly string $testsFolder = 'tests/Architecture',
        private readonly string $testsNamespace = 'Tests\\Architecture',
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->convertTests(...),
            $this->moveRuleFreeTests(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function convertTests(CodebaseTree $tree): void
    {
        $folder = $tree->root().'/'.$this->testsFolder;

        $this->withCases = [];

        foreach ($tree->files("namespace {$this->testsNamespace};") as $file) {
            if (! self::isTestFile($file, $folder)) {
                continue;
            }

            try {
                $this->convertFile($tree, $file);
            } catch (\Throwable $failure) {
                fwrite(STDERR, "{$file->path}\tleft as it is: {$failure->getMessage()}\n");
            }
        }

        $this->noteUnregistered($tree);
    }

    /**
     * @param  TreeFile  $file
     * @param  string  $folder
     * @return bool
     */
    private static function isTestFile(TreeFile $file, string $folder): bool
    {
        $name = basename($file->path);

        return dirname($file->path) === $folder && str_ends_with($name, 'Test.php') && $name !== 'ArchitectureTest.php';
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @return void
     */
    private function convertFile(CodebaseTree $tree, TreeFile $file): void
    {
        $class = $file->nodesOf(Class_::class)[0] ?? null;

        if ($class === null) {
            return;
        }

        $readings = $this->readTests($tree, $file, $class);
        $actions = array_merge([], ...array_values($readings));

        foreach (self::actionsOfType($actions, 'project') as $action) {
            $this->registerValidator($tree, $action);
        }

        foreach (self::actionsOfType($actions, 'case') as $action) {
            $this->addCase($tree, $action);
        }

        foreach (self::actionsOfType($actions, 'proof') as $action) {
            $this->addProof($tree, $action);
        }

        $this->removeMethods($file, $class, array_keys($readings));

        if (! $file->isDeleted()) {
            $old = CodebaseTree::resolvedNameOf(new Name($class->namespacedName->toString()));

            $this->machineryMoves[$old] = 'Tests\\Machinery\\Architecture\\'.$class->name->toString();
        }
    }

    /**
     * What each test that can be converted does, by the test's method name; every other test is reported.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  Class_  $class
     * @return array<string, list<array<string, mixed>>>
     */
    private function readTests(CodebaseTree $tree, TreeFile $file, Class_ $class): array
    {
        $readings = [];

        foreach ($class->getMethods() as $method) {
            if (! self::isTest($method)) {
                continue;
            }

            $reading = $this->read($tree, $class, $method);

            if (is_string($reading)) {
                $snapshot = $this->safeSnapshotOf($tree, $class, $method);
                $reading = is_string($snapshot) ? "{$reading}; {$snapshot}" : $snapshot;
            }

            if (is_string($reading)) {
                $ruleCount = count($this->rulesNamedIn($tree, $this->bodiesOf($class, $method)));

                self::refuse($tree, $file, $method, "{$reading} (names {$ruleCount} rules)");

                continue;
            }

            $readings[$method->name->toString()] = $reading;
        }

        return $this->withoutUnmatchedProofs($tree, $file, $class, $readings);
    }

    /**
     * Drops the tests whose tool proof has no fixture case of the same files to hang on, and reports them.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  Class_  $class
     * @param  array<string, list<array<string, mixed>>>  $readings
     * @return array<string, list<array<string, mixed>>>
     */
    private function withoutUnmatchedProofs(CodebaseTree $tree, TreeFile $file, Class_ $class, array $readings): array
    {
        $cases = self::actionsOfType(array_merge([], ...array_values($readings)), 'case');
        $kept = [];

        foreach ($readings as $name => $actions) {
            $method = $class->getMethod($name);

            $hasUnmatched = array_any(
                self::actionsOfType($actions, 'proof'),
                fn (array $proof) => ! $this->hasCase($tree, $cases, $proof),
            );

            if ($hasUnmatched && $method !== null) {
                self::refuse($tree, $file, $method, 'its tool proof has no fixture case of the same files');
            } else {
                $kept[$name] = $actions;
            }
        }

        return $kept;
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  list<array<string, mixed>>  $cases  the cases this file adds
     * @param  array<string, mixed>  $proof
     * @return bool
     */
    private function hasCase(CodebaseTree $tree, array $cases, array $proof): bool
    {
        foreach ($cases as $case) {
            if ($case['validator'] === $proof['validator'] && $case['paths'] === $proof['paths']) {
                return true;
            }
        }

        return $this->existingCase($tree, $proof['validator'], $proof['paths']) !== null;
    }

    /**
     * @param  list<array<string, mixed>>  $actions
     * @param  string  $type
     * @return list<array<string, mixed>>
     */
    private static function actionsOfType(array $actions, string $type): array
    {
        return array_values(array_filter($actions, static fn (array $action) => $action['type'] === $type));
    }

    /**
     * @param  ClassMethod  $method
     * @return bool
     */
    private static function isTest(ClassMethod $method): bool
    {
        return $method->isPublic() && ! $method->isStatic() && str_starts_with($method->name->toString(), 'test');
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  ClassMethod  $method
     * @param  string  $why
     * @return void
     */
    private static function refuse(CodebaseTree $tree, TreeFile $file, ClassMethod $method, string $why): void
    {
        $path = substr($file->path, strlen($tree->root()) + 1);

        fwrite(STDERR, "{$path}::{$method->name->toString()}\t{$why}\n");
    }

    // ----------[ Reading a test ]----------

    /**
     * What the test asserts, as actions, or why it cannot be converted.
     *
     * @param  CodebaseTree  $tree
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @return list<array<string, mixed>>|string
     */
    private function read(CodebaseTree $tree, Class_ $class, ClassMethod $method): array|string
    {
        try {
            return $this->readStatements($tree, $class, $method);
        } catch (UnexpectedValueException $refusal) {
            return $refusal->getMessage();
        }
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @return list<array<string, mixed>>
     */
    private function readStatements(CodebaseTree $tree, Class_ $class, ClassMethod $method): array
    {
        if ($method->params !== []) {
            throw new UnexpectedValueException('the test takes parameters');
        }

        $environment = [];
        $assertions = [];

        foreach ($method->stmts ?? [] as $statement) {
            $expression = $statement instanceof Expression ? $statement->expr : null;
            $local = $expression instanceof Assign ? self::localName($expression) : null;

            if ($expression instanceof Assign && $local !== null) {
                $environment[$local] = $this->bound($expression->expr, $environment, $class);
            } elseif ($expression instanceof MethodCall && self::isAssertion($expression)) {
                $assertions[] = $expression;
            } else {
                throw new UnexpectedValueException('it does more than assert on what a rule finds');
            }
        }

        if ($assertions === []) {
            throw new UnexpectedValueException('it asserts nothing');
        }

        $actions = [];

        foreach ($assertions as $assertion) {
            array_push($actions, ...$this->actionsOf($tree, $assertion, $environment, $class));
        }

        return self::namedCases($actions, $method->name->toString());
    }

    /**
     * The value a local holds, or null when the test builds it in a way the tool cannot read; reading it then refuses.
     *
     * @param  Expr  $expression
     * @param  array<string, Node|null>  $environment
     * @param  Class_  $class
     * @return Node|null
     */
    private function bound(Expr $expression, array $environment, Class_ $class): Node|null
    {
        try {
            return $this->copy($expression, $environment, $class);
        } catch (UnexpectedValueException) {
            return null;
        }
    }

    /**
     * The name of the local an assignment fills, none when it fills anything else.
     */
    private static function localName(Assign $assignment): string|null
    {
        $variable = $assignment->var;

        if ($variable instanceof Variable && is_string($variable->name)) {
            return $variable->name;
        }

        return null;
    }

    /**
     * @param  MethodCall  $call
     * @return bool
     */
    private static function isAssertion(MethodCall $call): bool
    {
        $isDeclaredHere = $call->var instanceof Variable && $call->var->name === 'this';

        return $isDeclaredHere && $call->name instanceof Identifier && str_starts_with($call->name->toString(), 'assert');
    }

    /**
     * Names each case after the test, numbered when the test makes several.
     *
     * @param  list<array<string, mixed>>  $actions
     * @param  string  $method
     * @return list<array<string, mixed>>
     */
    private static function namedCases(array $actions, string $method): array
    {
        $count = count(self::actionsOfType($actions, 'case'));
        $number = 0;
        $named = [];

        foreach ($actions as $action) {
            if ($action['type'] === 'case') {
                $number++;

                $action['name'] = self::caseName($method, $number, $count);
            }

            $named[] = $action;
        }

        return $named;
    }

    /**
     * @param  string  $method
     * @param  int  $number
     * @param  int  $count
     * @return string
     */
    private static function caseName(string $method, int $number, int $count): string
    {
        $words = str_replace('_', ' ', substr($method, str_starts_with($method, 'test_') ? 5 : 4));

        if ($count === 1) {
            return $words;
        }

        return "{$words} ({$number})";
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  MethodCall  $assertion
     * @param  array<string, Node|null>  $environment
     * @param  Class_  $class
     * @return list<array<string, mixed>>
     */
    private function actionsOf(CodebaseTree $tree, MethodCall $assertion, array $environment, Class_ $class): array
    {
        if (! $assertion->name instanceof Identifier) {
            throw new UnexpectedValueException('a call named by an expression compares nothing a rule finds');
        }

        $name = $assertion->name->toString();
        $arguments = [];

        foreach (self::argumentsOf($assertion) as $argument) {
            $arguments[] = $this->copy($argument->value, $environment, $class);
        }

        [$expected, $actual, $message] = match ($name) {
            'assertNoResults', 'assertEmpty' => [
                new Array_([]),
                $arguments[0] ?? null,
                $arguments[1] ?? null,
            ],
            'assertSame', 'assertEquals' => [
                $arguments[0] ?? null,
                $arguments[1] ?? null,
                $arguments[2] ?? null,
            ],
            default => throw new UnexpectedValueException("{$name} is not a comparison of what a rule finds"),
        };

        if (! $expected instanceof Expr || ! $actual instanceof Expr) {
            throw new UnexpectedValueException("{$name} lacks what it compares");
        }

        if ($actual instanceof StaticCall && $this->isTesterCall($actual, 'findingsOf')) {
            return [
                $this->projectAction($tree, $actual, $expected, $message),
            ];
        }

        return [
            $this->fixtureAction($tree, $actual, $expected),
        ];
    }

    /**
     * The test asserts that the project keeps the rule.
     *
     * @param  CodebaseTree  $tree
     * @param  StaticCall  $call
     * @param  Expr  $expected
     * @param  Node|null  $message
     * @return array<string, mixed>
     */
    private function projectAction(CodebaseTree $tree, StaticCall $call, Expr $expected, Node|null $message = null): array
    {
        if (! $expected instanceof Array_ || $expected->items !== []) {
            throw new UnexpectedValueException('it expects findings in the project');
        }

        $validator = self::scanOf(self::flatArguments($call)[0] ?? $expected)[0];
        $text = $message instanceof Expr ? $this->messageText($message, $call) : null;

        if ($text !== null && ! $this->isOverridden($tree, $validator, 'message')) {
            self::assertInTree($tree, $validator);
        }

        return [
            'type' => 'project',
            'validator' => $validator,
            'message' => $text,
        ];
    }

    /**
     * The text a failure of the rule asks for, none when the rule's own message() says it.
     */
    private function messageText(Expr $message, StaticCall $findings): string|null
    {
        $textPieces = [];
        $isDeclaredHere = false;

        foreach (self::concatenated($message) as $segment) {
            if ($segment instanceof String_) {
                $textPieces[] = $segment->value;
            } elseif ($segment instanceof StaticCall && $this->isTesterCall($segment, 'messageOf')) {
                $isDeclaredHere = true;
            } elseif (! self::isJoinOf($segment, $findings)) {
                throw new UnexpectedValueException('its message is built from other values');
            }
        }

        $text = implode($textPieces);

        if ($isDeclaredHere || Option::fromValue(trim($text))->isEmpty()) {
            return null;
        }

        return trim($text);
    }

    /**
     * The parts a chain of concatenations joins, left to right.
     *
     * @param  Expr  $expression
     * @return list<Expr>
     */
    private static function concatenated(Expr $expression): array
    {
        if (! $expression instanceof Expr\BinaryOp\Concat) {
            return [
                $expression,
            ];
        }

        return [
            ...self::concatenated($expression->left),
            ...self::concatenated($expression->right),
        ];
    }

    /**
     * Whether the part is implode(separator, the very findings the test asserts on).
     */
    private static function isJoinOf(Expr $segment, StaticCall $findings): bool
    {
        $isImplode = $segment instanceof FuncCall && self::isFunction($segment, 'implode');
        $arguments = $isImplode ? self::argumentsOf($segment) : [];

        return count($arguments) === 2 && serialize($arguments[1]->value) === serialize($findings);
    }

    /**
     * The test asserts what the rule finds on fixture files.
     *
     * @param  CodebaseTree  $tree
     * @param  Expr  $actual
     * @param  Expr  $expected
     * @return array<string, mixed>
     */
    private function fixtureAction(CodebaseTree $tree, Expr $actual, Expr $expected): array
    {
        $seen = $this->observe($tree, $actual);
        $validator = $seen['validator'];

        self::assertInTree($tree, $validator);
        self::assertPure($expected);

        if ($seen['kind'] === 'proof') {
            return [
                'type' => 'proof',
                'validator' => $validator,
                'paths' => $seen['paths'],
                'expected' => self::listOf($expected),
                'tool' => $seen['tool'],
            ];
        }

        $this->assertFixturesEditable($tree, $validator);

        return [
            'type' => 'case',
            'validator' => $validator,
            'paths' => $seen['paths'],
            'expected' => $seen['kind'] === 'faults' ? self::faultList($expected) : self::listOf($expected),
            'configuredValidator' => $seen['configuredValidator'],
        ];
    }

    /**
     * What the asserted call asks of which rule on which files.
     *
     * @param  CodebaseTree  $tree
     * @param  Expr  $actual
     * @return array{kind: string, validator: string, configuredValidator: New_|null, paths: list<string>, tool: New_|null}
     */
    private function observe(CodebaseTree $tree, Expr $actual): array
    {
        if ($actual instanceof MethodCall && $actual->var instanceof New_ && self::isCalled($actual, 'validate')) {
            return $this->observeValidate($actual);
        }

        if ($actual instanceof StaticCall && $this->isTesterCall($actual, 'findings')) {
            $seen = $this->observeFindings($actual, 'flat');

            $this->assertDefaultValidate($tree, $seen['validator']);

            return $seen;
        }

        if ($actual instanceof StaticCall && self::isProjectClass($actual->class)) {
            return $this->observeLocalFunction($tree, $actual);
        }

        throw new UnexpectedValueException('what it asserts on is not what a rule finds on fixture files');
    }

    /**
     * @param  MethodCall  $call
     * @return array{kind: string, validator: string, configuredValidator: New_|null, paths: list<string>, tool: New_|null}
     */
    private function observeValidate(MethodCall $call): array
    {
        $getter = self::argumentsOf($call)[0]->value ?? null;

        $isFound = $getter instanceof StaticCall
            && ($this->isTesterCall($getter, 'findingsByFile') || $this->isTesterCall($getter, 'findingsInFolders'));

        if (! $isFound) {
            throw new UnexpectedValueException('validate is not given the findings of the files');
        }

        [$validator, $configuredValidator] = self::scanOf($call->var);
        $seen = $this->observeFindings($getter, 'validate');

        if ($seen['validator'] !== $validator) {
            throw new UnexpectedValueException('a rule judges the findings of another rule');
        }

        $seen['configuredValidator'] ??= $configuredValidator;

        return $seen;
    }

    /**
     * @param  StaticCall  $call
     * @param  string  $type
     * @return array{kind: string, validator: string, configuredValidator: New_|null, paths: list<string>, tool: New_|null}
     */
    private function observeFindings(StaticCall $call, string $type): array
    {
        $arguments = self::flatArguments($call);

        [$validator, $configuredValidator] = self::scanOf($arguments[0] ?? $call);

        return [
            'kind' => $type,
            'validator' => $validator,
            'configuredValidator' => $configuredValidator,
            'paths' => self::pathsOf($arguments[1] ?? $call),
            'tool' => null,
        ];
    }

    /**
     * The test case's own support methods: the faults of a rule as lines, and what a rule finds once its tool ran.
     *
     * @param  CodebaseTree  $tree
     * @param  StaticCall  $call
     * @return array{kind: string, validator: string, configuredValidator: New_|null, paths: list<string>, tool: New_|null}
     */
    private function observeLocalFunction(CodebaseTree $tree, StaticCall $call): array
    {
        if (! $call->name instanceof Identifier) {
            throw new UnexpectedValueException('a call named by an expression is not a helper of rule findings');
        }

        $name = $call->name->toString();
        $arguments = self::flatArguments($call);

        if ($name === 'validatorFaults') {
            [$validator, $configuredValidator] = self::scanOf($arguments[0] ?? $call);

            $this->assertDefaultValidate($tree, $validator);

            return [
                'kind' => 'faults',
                'validator' => $validator,
                'configuredValidator' => $configuredValidator,
                'paths' => array_map(self::pathOf(...), array_slice($arguments, 1)),
                'tool' => null,
            ];
        }

        if ($name === 'findingsAfterTool') {
            $tool = $arguments[0] ?? null;
            [$validator] = self::scanOf($arguments[1] ?? $call);

            if (! $tool instanceof New_ || ! $tool->class instanceof Name) {
                throw new UnexpectedValueException('the tool it runs is not built on the spot');
            }

            self::assertPure($tool);

            return [
                'kind' => 'proof',
                'validator' => $validator,
                'configuredValidator' => null,
                'paths' => self::pathsOf($arguments[2] ?? $call),
                'tool' => $tool,
            ];
        }

        throw new UnexpectedValueException("{$name} is not a helper of rule findings");
    }

    /**
     * @param  StaticCall  $call
     * @param  string  $method
     * @return bool
     */
    private function isTesterCall(StaticCall $call, string $method): bool
    {
        $tester = ClassNameText::shortName($this->testerClass);

        return $call->class instanceof Name && $call->class->getLast() === $tester && self::isCalled($call, $method);
    }

    /**
     * The arguments of a call written out, refusing a first-class callable such as method(...).
     *
     * @param  FuncCall|MethodCall|StaticCall  $call
     * @return list<Arg>
     */
    private static function argumentsOf(FuncCall|MethodCall|StaticCall $call): array
    {
        if ($call->isPartialFunctionApplication()) {
            throw new UnexpectedValueException('it holds a callable of a method');
        }

        return array_values($call->getArgs());
    }

    /**
     * @param  FuncCall  $call
     * @param  string  $function
     * @return bool
     */
    private static function isFunction(FuncCall $call, string $function): bool
    {
        return $call->name instanceof Name && $call->name->toLowerString() === $function;
    }

    /**
     * @param  MethodCall|StaticCall  $call
     * @param  string  $method
     * @return bool
     */
    private static function isCalled(MethodCall|StaticCall $call, string $method): bool
    {
        return $call->name instanceof Identifier && $call->name->toString() === $method;
    }

    /**
     * @param  Node  $class
     * @return bool
     */
    private static function isProjectClass(Node $class): bool
    {
        return $class instanceof Name && in_array($class->toLowerString(), ['self', 'static'], true);
    }

    /**
     * The rule a call names, with the rule built on the spot when it takes settings of its own.
     *
     * @param  Node  $scan
     * @return array{string, New_|null}
     */
    private static function scanOf(Node $scan): array
    {
        $isClassName = $scan instanceof ClassConstFetch && $scan->name instanceof Identifier
            && $scan->name->toString() === 'class' && $scan->class instanceof Name;

        if ($isClassName) {
            return [
                $scan->class->toString(),
                null,
            ];
        }

        if ($scan instanceof New_ && $scan->class instanceof Name) {
            $configuredValidator = $scan->getArgs() === [] ? null : $scan;

            if ($configuredValidator !== null) {
                self::assertPure($configuredValidator);
            }

            return [
                $scan->class->toString(),
                $configuredValidator,
            ];
        }

        throw new UnexpectedValueException('the rule it asks is not named by its class');
    }

    /**
     * The fixture files a call names, relative to the project.
     *
     * @param  Node  $paths
     * @return list<string>
     */
    private static function pathsOf(Node $paths): array
    {
        if (! $paths instanceof Array_) {
            return [
                self::pathOf($paths),
            ];
        }

        $found = [];

        foreach ($paths->items as $item) {
            if ($item->key !== null || $item->unpack) {
                throw new UnexpectedValueException('the files are not a plain list');
            }

            $found[] = self::pathOf($item->value);
        }

        return $found;
    }

    /**
     * @param  Node  $path
     * @return string
     */
    private static function pathOf(Node $path): string
    {
        $text = self::literalOf($path);
        $relative = ltrim($text, '/');

        if (! str_starts_with($relative, self::FIXTURES)) {
            throw new UnexpectedValueException("{$text} is not under ".self::FIXTURES);
        }

        return $relative;
    }

    /**
     * The text of a string the code writes out: literals, their concatenations, base_path() and implode() of literals.
     */
    private static function literalOf(Node $expression): string
    {
        return implode(self::literalPiecesOf($expression));
    }

    /**
     * The pieces of a string the code writes out, in order; base_path() without a path adds none.
     *
     * @param  Node  $expression
     * @return list<string>
     */
    private static function literalPiecesOf(Node $expression): array
    {
        if ($expression instanceof String_) {
            return [
                $expression->value,
            ];
        }

        if ($expression instanceof Expr\BinaryOp\Concat) {
            return [
                ...self::literalPiecesOf($expression->left),
                ...self::literalPiecesOf($expression->right),
            ];
        }

        if ($expression instanceof FuncCall && $expression->name instanceof Name) {
            return self::literalPiecesOfCall($expression, $expression->name);
        }

        throw new UnexpectedValueException('a value it needs is not a literal');
    }

    /**
     * @param  FuncCall  $call
     * @param  Name  $name
     * @return list<string>
     */
    private static function literalPiecesOfCall(FuncCall $call, Name $name): array
    {
        $function = $name->toLowerString();
        $arguments = self::argumentsOf($call);

        if ($function === 'base_path') {
            if ($arguments === []) {
                return [];
            }

            return self::literalPiecesOf($arguments[0]->value);
        }

        $list = $arguments[1]->value ?? null;

        if ($function === 'implode' && $list instanceof Array_) {
            $segments = array_map(static fn (ArrayItem $item) => self::literalOf($item->value), $list->items);

            return [
                implode(self::literalOf($arguments[0]->value), $segments),
            ];
        }

        throw new UnexpectedValueException("{$function}() is not a call it can read");
    }

    /**
     * What a rule finds, from the lines `path:fault` a test spells out; the rule's faults are the text after the path.
     */
    private static function faultList(Expr $expected): Array_
    {
        $text = self::literalOf($expected);
        $faults = [];

        foreach (Option::fromValue($text)->isEmpty() ? [] : explode("\n", $text) as $line) {
            $colon = strpos($line, ':');

            if ($colon === false) {
                throw new UnexpectedValueException('a fault line of the test names no path');
            }

            $faults[] = new ArrayItem(new String_(substr($line, $colon + 1)));
        }

        return new Array_($faults);
    }

    /**
     * What the rule must find, as a plain list.
     */
    private static function listOf(Expr $expected): Array_
    {
        if (! $expected instanceof Array_) {
            throw new UnexpectedValueException('it expects something other than a list of findings');
        }

        foreach ($expected->items as $item) {
            if ($item->key !== null || $item->unpack) {
                throw new UnexpectedValueException('it expects a map, not a list of findings');
            }
        }

        return $expected;
    }

    /**
     * The arguments of a call, with a spread of a literal list written out; none may be named.
     *
     * @param  StaticCall|MethodCall  $call
     * @return list<Expr>
     */
    private static function flatArguments(StaticCall|MethodCall $call): array
    {
        return self::flatten(self::argumentsOf($call));
    }

    /**
     * @param  list<Arg>  $arguments
     * @return list<Expr>
     */
    private static function flatten(array $arguments): array
    {
        $values = [];

        foreach ($arguments as $argument) {
            if ($argument->name !== null) {
                throw new UnexpectedValueException('it passes a named argument');
            }

            if (! $argument->unpack) {
                $values[] = $argument->value;

                continue;
            }

            if (! $argument->value instanceof Array_) {
                throw new UnexpectedValueException('it spreads a value it cannot read');
            }

            foreach ($argument->value->items as $item) {
                $values[] = $item->value;
            }
        }

        return $values;
    }

    // ----------[ Following values through the test ]----------

    /**
     * A copy of the expression that stands alone: locals, constants of the test and support methods of the test written out,
     * every class named in full, and none of the test file's positions.
     *
     * @param  Node  $node
     * @param  array<string, Node|null>  $environment
     * @param  Class_  $class
     * @param  int  $depth
     * @return Node
     */
    private function copy(Node $node, array $environment, Class_ $class, int $depth = 0): Node
    {
        if ($depth > self::MAX_DEPTH) {
            throw new UnexpectedValueException('it nests too deeply to read');
        }

        if ($node instanceof Variable) {
            return self::boundValue($node, $environment);
        }

        if ($node instanceof Name) {
            return self::copyName($node);
        }

        if ($node instanceof ClassConstFetch && self::isProjectClass($node->class)) {
            return $this->classConstant($node, $class, $depth);
        }

        if (($node instanceof MethodCall || $node instanceof StaticCall) && $this->isFunctionCall($node, $class)) {
            return $this->functionResult($node, $environment, $class, $depth);
        }

        $copy = clone $node;

        $copy->setAttributes(array_intersect_key($node->getAttributes(), array_flip(self::KEPT_ATTRIBUTES)));

        foreach ($node->getSubNodeNames() as $property) {
            $copy->$property = $this->copyValue($node->$property, $environment, $class, $depth + 1);
        }

        return $copy;
    }

    /**
     * @param  mixed  $value
     * @param  array<string, Node|null>  $environment
     * @param  Class_  $class
     * @param  int  $depth
     * @return mixed
     */
    private function copyValue(mixed $value, array $environment, Class_ $class, int $depth): mixed
    {
        if ($value instanceof Node) {
            return $this->copy($value, $environment, $class, $depth);
        }

        if (! is_array($value)) {
            return $value;
        }

        $copies = [];

        foreach ($value as $key => $item) {
            $copies[$key] = $this->copyValue($item, $environment, $class, $depth);
        }

        return $copies;
    }

    /**
     * @param  Variable  $variable
     * @param  array<string, Node|null>  $environment
     * @return Node
     */
    private static function boundValue(Variable $variable, array $environment): Node
    {
        $name = $variable->name;
        $bound = is_string($name) ? ($environment[$name] ?? null) : null;

        if ($bound === null) {
            $shown = is_string($name) ? "\${$name}" : 'a variable';

            throw new UnexpectedValueException("{$shown} is not a value it can read");
        }

        return unserialize(serialize($bound));
    }

    /**
     * A class name written in full; the function and constant names, and self and static, stay as written.
     */
    private static function copyName(Name $name): Name
    {
        $parent = $name->getAttribute('parent');
        $isFunctionOrConstant = $parent instanceof FuncCall || $parent instanceof ConstFetch;

        if ($isFunctionOrConstant || self::isRelativeClass($name)) {
            return new Name($name->toString());
        }

        return new FullyQualified(CodebaseTree::resolvedNameOf($name));
    }

    /**
     * Whether the name is self, static or parent, which only the running class can resolve.
     */
    private static function isRelativeClass(Name $name): bool
    {
        return in_array($name->toLowerString(), ['self', 'static', 'parent'], true);
    }

    /**
     * @param  ClassConstFetch  $fetch
     * @param  Class_  $class
     * @param  int  $depth
     * @return Node
     */
    private function classConstant(ClassConstFetch $fetch, Class_ $class, int $depth): Node
    {
        if (! $fetch->name instanceof Identifier) {
            throw new UnexpectedValueException('a constant named by an expression is not one the test declares');
        }

        $name = $fetch->name->toString();

        foreach ($class->stmts as $statement) {
            foreach ($statement instanceof ClassConst ? $statement->consts : [] as $constant) {
                if ($constant->name->toString() === $name && $name !== 'class') {
                    return $this->copy($constant->value, [], $class, $depth + 1);
                }
            }
        }

        throw new UnexpectedValueException("{$name} is not a constant the test declares");
    }

    /**
     * @param  MethodCall|StaticCall  $call
     * @param  Class_  $class
     * @return bool
     */
    private function isFunctionCall(MethodCall|StaticCall $call, Class_ $class): bool
    {
        if (! $call->name instanceof Identifier || $class->getMethod($call->name->toString()) === null) {
            return false;
        }

        if ($call instanceof StaticCall) {
            return self::isProjectClass($call->class);
        }

        return $call->var instanceof Variable && $call->var->name === 'this';
    }

    /**
     * What a support method of the test returns for the call's arguments, when it only binds locals and returns one value.
     *
     * @param  MethodCall|StaticCall  $call
     * @param  array<string, Node|null>  $environment
     * @param  Class_  $class
     * @param  int  $depth
     * @return Node
     */
    private function functionResult(MethodCall|StaticCall $call, array $environment, Class_ $class, int $depth): Node
    {
        $localFunction = $call->name instanceof Identifier ? $class->getMethod($call->name->toString()) : null;

        if ($localFunction === null) {
            throw new UnexpectedValueException('it calls a helper it cannot find');
        }

        $arguments = [];

        foreach (self::argumentsOf($call) as $argument) {
            $arguments[] = $this->copy($argument, $environment, $class, $depth + 1);
        }

        /** @var list<Arg> $arguments */
        $local = $this->parameterValues($localFunction, self::flatten($arguments), $class, $depth);

        foreach ($localFunction->stmts ?? [] as $statement) {
            if ($statement instanceof Return_ && $statement->expr !== null) {
                return $this->copy($statement->expr, $local, $class, $depth + 1);
            }

            $assignment = $statement instanceof Expression ? $statement->expr : null;
            $name = $assignment instanceof Assign ? self::localName($assignment) : null;

            if (! $assignment instanceof Assign || $name === null) {
                throw new UnexpectedValueException("{$localFunction->name->toString()}() does more than build one value");
            }

            $local[$name] = $this->copy($assignment->expr, $local, $class, $depth + 1);
        }

        throw new UnexpectedValueException("{$localFunction->name->toString()}() returns nothing");
    }

    /**
     * The support method's parameters bound to the call's arguments, a variadic one to the list of the rest.
     *
     * @param  ClassMethod  $localFunction
     * @param  list<Expr>  $arguments
     * @param  Class_  $class
     * @param  int  $depth
     * @return array<string, Node|null>
     */
    private function parameterValues(ClassMethod $localFunction, array $arguments, Class_ $class, int $depth): array
    {
        $local = [];

        foreach ($localFunction->params as $index => $parameter) {
            $name = $parameter->var->name ?? null;

            if (! is_string($name)) {
                throw new UnexpectedValueException('a parameter of a helper it calls has no plain name');
            }

            $given = $arguments[$index] ?? null;

            if ($parameter->variadic) {
                $rest = array_map(static fn (Expr $value) => new ArrayItem($value), array_slice($arguments, $index));

                $local[$name] = new Array_($rest);

                break;
            }

            if ($given === null && $parameter->default !== null) {
                $given = $this->copy($parameter->default, [], $class, $depth + 1);
            }

            if ($given === null) {
                throw new UnexpectedValueException("{$localFunction->name->toString()}() lacks an argument");
            }

            $local[$name] = $given;
        }

        return $local;
    }

    /**
     * Refuses a value that still holds something only the running test knows.
     */
    private static function assertPure(Node $node): void
    {
        if (TreeFile::findIn($node, self::isImpure(...)) !== []) {
            throw new UnexpectedValueException('a value it needs is built from the running test');
        }
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isImpure(Node $node): bool
    {
        return $node instanceof Variable
            || $node instanceof MethodCall
            || $node instanceof Expr\NullsafeMethodCall
            || $node instanceof Expr\Closure
            || $node instanceof Expr\ArrowFunction
            || $node instanceof Class_
            || ($node instanceof Name && self::isRelativeClass($node));
    }

    // ----------[ Reading the rules ]----------

    /**
     * @param  CodebaseTree  $tree
     * @param  string  $validator
     * @return void
     */
    private static function assertInTree(CodebaseTree $tree, string $validator): void
    {
        if ($tree->classDeclaration($validator) === null) {
            throw new UnexpectedValueException("{$validator} is not a class of the tree");
        }
    }

    /**
     * Whether the class or a parent of the project, other than the base rule, declares the method.
     */
    private function isOverridden(CodebaseTree $tree, string $class, string $method): bool
    {
        $owner = $tree->methodOf($class, $method)?->getAttribute('parent');

        return $owner instanceof Class_ && $owner->namespacedName?->toString() !== CodeValidator::class;
    }

    /**
     * A rule whose validate() judges more than it merges gives something other than the findings a test reads.
     */
    private function assertDefaultValidate(CodebaseTree $tree, string $validator): void
    {
        if ($this->isOverridden($tree, $validator, 'validate')) {
            throw new UnexpectedValueException("{$validator} judges its findings in validate()");
        }
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  string  $validator
     * @return void
     */
    private function assertFixturesEditable(CodebaseTree $tree, string $validator): void
    {
        $method = $tree->classDeclaration($validator)?->getMethod('fixtures');

        if ($method !== null && self::returnedList($method) === null) {
            throw new UnexpectedValueException("fixtures() of {$validator} builds its list another way");
        }
    }

    /**
     * The list a method returns when its last statement returns a list written out.
     */
    private static function returnedList(ClassMethod|null $method = null): Array_|null
    {
        $statements = $method->stmts ?? [];
        $last = end($statements);
        $list = $last instanceof Return_ ? $last->expr : null;

        if ($list instanceof Array_) {
            return $list;
        }

        return null;
    }

    /**
     * The fixture case of the rule that judges exactly these files, when its list holds one.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $validator
     * @param  list<string>  $paths
     * @return New_|null
     */
    private function existingCase(CodebaseTree $tree, string $validator, array $paths): New_|null
    {
        $list = self::returnedList($tree->classDeclaration($validator)?->getMethod('fixtures'));

        foreach ($list->items ?? [] as $item) {
            $case = $item->value;

            if ($case instanceof New_ && self::pathsOfCase($case) === $paths) {
                return $case;
            }
        }

        return null;
    }

    /**
     * @param  New_  $case
     * @return list<string>|null
     */
    private static function pathsOfCase(New_ $case): array|null
    {
        $paths = null;

        foreach ($case->getArgs() as $position => $argument) {
            $isPaths = $argument->name === null ? $position === 1 : $argument->name->toString() === 'paths';
            $paths = $isPaths ? $argument->value : $paths;
        }

        if (! $paths instanceof Array_) {
            return null;
        }

        $strings = [];

        foreach ($paths->items as $item) {
            $strings[] = $item->value instanceof String_ ? $item->value->value : null;
        }

        if (in_array(null, $strings, true)) {
            return null;
        }

        return $strings;
    }

    // ----------[ Changing the tree ]----------

    /**
     * Lists the rule among the tester's VALIDATORS, takes it off FACT_SCANS, and gives it the text the test passed.
     *
     * @param  CodebaseTree  $tree
     * @param  array<string, mixed>  $action
     */
    private function registerValidator(CodebaseTree $tree, array $action): void
    {
        $validator = $action['validator'];
        $tester = $tree->declaringFileOf($this->testerClass);
        $listed = $tester === null ? null : self::constantList($tester, 'VALIDATORS');

        if ($tester === null || $listed === null) {
            return;
        }

        if (! self::isListed($listed, $validator)) {
            $listed->items[] = new ArrayItem(new ClassConstFetch(ClassNameWriter::nameFor($tester, $validator), 'class'));
        }

        $scans = self::constantList($tester, 'FACT_SCANS');

        if ($scans !== null) {
            $scans->items = array_values(array_filter(
                $scans->items,
                fn (ArrayItem|null $item = null) => ! self::namesClass($item, $validator),
            ));
        }

        $tester->markChanged();

        if ($action['message'] !== null && ! $this->isOverridden($tree, $validator, 'message')) {
            $this->addMessage($tree, $validator, $action['message']);
        }
    }

    /**
     * @param  TreeFile  $file
     * @param  string  $name
     * @return Array_|null
     */
    private static function constantList(TreeFile $file, string $name): Array_|null
    {
        foreach ($file->nodesOf(ClassConst::class) as $statement) {
            foreach ($statement->consts as $constant) {
                if ($constant->name->toString() === $name && $constant->value instanceof Array_) {
                    return $constant->value;
                }
            }
        }

        return null;
    }

    /**
     * @param  Array_|null  $list
     * @param  string  $class
     * @return bool
     */
    private static function isListed(Array_|null $list, string $class): bool
    {
        return array_any($list->items ?? [], static fn (ArrayItem|null $item = null) => self::namesClass($item, $class));
    }

    /**
     * @param  ArrayItem|null  $item
     * @param  string  $class
     * @return bool
     */
    private static function namesClass(ArrayItem|null $item, string $class): bool
    {
        $fetch = $item?->value;

        return $fetch instanceof ClassConstFetch && $fetch->class instanceof Name
            && CodebaseTree::resolvedNameOf($fetch->class) === $class;
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  string  $validator
     * @param  string  $text
     * @return void
     */
    private function addMessage(CodebaseTree $tree, string $validator, string $text): void
    {
        $method = new ClassMethod('message', [
            'flags' => Modifiers::PUBLIC,
            'returnType' => new Identifier('string'),
            'stmts' => [
                new Return_(new String_($text)),
            ],
        ]);

        $method->setDocComment(new Doc("/**\n * What a failure asks the reader to do.\n */"));

        $this->appendMember($tree, $validator, $method);
    }

    /**
     * Adds a fixture case to the rule's fixtures(), written first when the rule has none.
     *
     * @param  CodebaseTree  $tree
     * @param  array<string, mixed>  $action
     */
    private function addCase(CodebaseTree $tree, array $action): void
    {
        $validator = $action['validator'];
        $file = $tree->declaringFileOf($validator);
        $class = $tree->classDeclaration($validator);

        if ($file === null || $class === null) {
            return;
        }

        $item = new ArrayItem($this->caseNode($file, $action));
        $list = self::returnedList($class->getMethod('fixtures'));

        $this->withCases[$validator] = $validator;

        if ($list !== null) {
            $list->items[] = $item;

            $file->markChanged();

            return;
        }

        $method = new ClassMethod('fixtures', [
            'flags' => Modifiers::PUBLIC,
            'returnType' => new Identifier('array'),
            'stmts' => [
                new Return_(new Array_([$item], ['kind' => Array_::KIND_SHORT])),
            ],
        ]);

        $method->setDocComment(new Doc("/**\n * @return list<FixtureCase>\n */"));

        $this->appendMember($tree, $validator, $method);
    }

    /**
     * @param  TreeFile  $file
     * @param  array<string, mixed>  $action
     * @return New_
     */
    private function caseNode(TreeFile $file, array $action): New_
    {
        $paths = new Array_(
            array_map(static fn (string $path) => new ArrayItem(new String_($path)), $action['paths']),
            [
                'kind' => Array_::KIND_SHORT,
            ],
        );

        $arguments = [
            new Arg(new String_($action['name'])),
            new Arg($paths),
            new Arg($this->localized($file, $action['expected'])),
        ];

        if ($action['configuredValidator'] instanceof New_) {
            $configuredValidator = $this->localized($file, $action['configuredValidator']);

            $arguments[] = new Arg($configuredValidator, false, false, [], new Identifier('configuredValidator'));
        }

        return new New_(ClassNameWriter::nameFor($file, FixtureCase::class), $arguments);
    }

    /**
     * Sets what the rule still finds after its tool ran on the case of the same files, and names the tool in the rule.
     *
     * @param  CodebaseTree  $tree
     * @param  array<string, mixed>  $action
     */
    private function addProof(CodebaseTree $tree, array $action): void
    {
        $validator = $action['validator'];
        $file = $tree->declaringFileOf($validator);
        $case = $this->existingCase($tree, $validator, $action['paths']);

        if ($file === null || $case === null) {
            return;
        }

        if (! self::hasLeftAfterTool($case)) {
            $left = $this->localized($file, $action['expected']);

            $case->args[] = new Arg($left, false, false, [], new Identifier('leftAfterTool'));

            $file->markChanged();
        }

        if ($this->isOverridden($tree, $validator, 'fixingTool')) {
            return;
        }

        $tool = $this->localized($file, $action['tool']);
        $returnType = new UnionType([ClassNameWriter::nameFor($file, RefactorTool::class), new Identifier('null')]);

        $method = new ClassMethod('fixingTool', [
            'flags' => Modifiers::PUBLIC,
            'returnType' => $returnType,
            'stmts' => [
                new Return_($tool),
            ],
        ]);

        $method->setDocComment(new Doc("/**\n * The tool that fixes what the rule finds.\n */"));

        $this->appendMember($tree, $validator, $method);
    }

    /**
     * Whether the case names what the rule finds after its tool ran, by name or as its fourth argument.
     */
    private static function hasLeftAfterTool(New_ $case): bool
    {
        foreach ($case->getArgs() as $position => $argument) {
            $isLeft = $argument->name === null ? $position === 3 : $argument->name->toString() === 'leftAfterTool';

            if ($isLeft) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  string  $validator
     * @param  ClassMethod  $method
     * @return void
     */
    private function appendMember(CodebaseTree $tree, string $validator, ClassMethod $method): void
    {
        $file = $tree->declaringFileOf($validator);
        $class = $tree->classDeclaration($validator);

        if ($file === null || $class === null) {
            return;
        }

        $method->setAttribute('parent', $class);

        $class->stmts[] = $method;

        $file->markChanged();
    }

    /**
     * Takes the converted tests out of the class, and the file out of the project when no test is left.
     *
     * @param  TreeFile  $file
     * @param  Class_  $class
     * @param  list<string>  $names
     */
    private function removeMethods(TreeFile $file, Class_ $class, array $names): void
    {
        if ($names === []) {
            return;
        }

        $kept = [];

        foreach ($class->stmts as $statement) {
            if (! $statement instanceof ClassMethod || ! in_array($statement->name->toString(), $names, true)) {
                $kept[] = $statement;
            }
        }

        $class->stmts = $kept;

        $file->markChanged();

        if (! array_any($class->getMethods(), self::isTest(...))) {
            $file->delete();
        }
    }

    /**
     * The expression with every class it names written as the file writes it, imported when the file lacks the import.
     */
    private function localized(TreeFile $file, Expr $expression): Expr
    {
        $visitor = new class(ClassNameWriter::nameFor($file, ?)) extends NodeVisitorAbstract
        {
            public function __construct(private readonly Closure $name) {}

            #[Override]
            public function leaveNode(Node $node): Node|null
            {
                if ($node instanceof FullyQualified) {
                    return ($this->name)($node->toString());
                }

                return null;
            }
        };

        new NodeTraverser($visitor)->traverse([$expression]);

        return $expression;
    }

    /**
     * Names which rules gained fixture cases that ArchitectureTest does not run yet, as they are not in VALIDATORS.
     */
    private function noteUnregistered(CodebaseTree $tree): void
    {
        $tester = $tree->declaringFileOf($this->testerClass);
        $listed = $tester === null ? null : self::constantList($tester, 'VALIDATORS');

        foreach ($this->withCases as $validator) {
            if (! self::isListed($listed, $validator)) {
                fwrite(STDERR, "note\t{$validator} has fixture cases and is not in VALIDATORS yet\n");
            }
        }
    }

    /**
     * The snapshot of a test, or why taking it failed: a failure only leaves the test where it is.
     *
     * @param  CodebaseTree  $tree
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @return list<array<string, mixed>>|string
     */
    private function safeSnapshotOf(CodebaseTree $tree, Class_ $class, ClassMethod $method): array|string
    {
        try {
            return $this->snapshotOf($tree, $class, $method);
        } catch (\Throwable $failure) {
            return "no snapshot: {$failure->getMessage()}";
        }
    }

    /**
     * A test the reader cannot follow, taken by what it touches: the one rule it names and the fixture files it names
     * give a fixture case expecting what the rule finds there now; the one rule alone gives the rule's registration.
     *
     * @param  CodebaseTree  $tree
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @return list<array<string, mixed>>
     */
    private function snapshotOf(CodebaseTree $tree, Class_ $class, ClassMethod $method): array
    {
        $bodies = $this->bodiesOf($class, $method);
        $rules = $this->rulesNamedIn($tree, $bodies);
        $validators = array_values(array_filter($rules, str_starts_with(?, 'Tests\\Architecture\\Validators\\')));
        $rules = count($rules) > 1 && count($validators) === 1 ? $validators : $rules;

        if ($rules === []) {
            throw new UnexpectedValueException('it names no rule');
        }

        $paths = self::fixturePathsIn([...$bodies, ...$class->getConstants()]);
        $actions = [];

        foreach ($rules as $number => $rule) {
            if ($paths === []) {
                $actions[] = [
                    'type' => 'project',
                    'validator' => $rule,
                    'message' => null,
                ];

                continue;
            }

            [$configuredValidator, $settings] = self::validateIn($bodies, $rule, $tree->root(), $class) ?? [
                null,
                [],
            ];

            $found = $this->findingsNow($tree, $rule, $settings, $paths);

            $actions[] = [
                'type' => 'case',
                'validator' => $rule,
                'paths' => $paths,
                'expected' => self::valueNode($found),
                'configuredValidator' => $configuredValidator,
                'name' => self::caseName($method->name->toString(), $number + 1, count($rules)),
            ];
        }

        return $actions;
    }

    /**
     * The test's own method and every support method of its class it calls, a few calls deep.
     *
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @return list<ClassMethod>
     */
    private function bodiesOf(Class_ $class, ClassMethod $method): array
    {
        $bodies = [$method->name->toString() => $method];
        $waiting = [$method];

        while ($waiting !== []) {
            $current = array_pop($waiting);

            foreach (new NodeFinder()->findInstanceOf($current, Expr\CallLike::class) as $call) {
                if (! $call instanceof MethodCall && ! $call instanceof StaticCall) {
                    continue;
                }

                $name = $call->name instanceof Identifier ? $call->name->toString() : null;
                $localFunction = $name === null ? null : $class->getMethod($name);

                if ($localFunction !== null && ! isset($bodies[$name])) {
                    $bodies[$name] = $localFunction;

                    $waiting[] = $localFunction;
                }
            }
        }

        return array_values($bodies);
    }

    /**
     * The architecture rules the bodies name, by `X::class` or `new X(...)`.
     *
     * @param  CodebaseTree  $tree
     * @param  list<Node>  $bodies
     * @return list<class-string<CodeValidator<mixed>>>
     */
    private function rulesNamedIn(CodebaseTree $tree, array $bodies): array
    {
        $rules = [];

        foreach (new NodeFinder()->findInstanceOf($bodies, Expr::class) as $node) {
            if ((! $node instanceof ClassConstFetch && ! $node instanceof New_) || ! $node->class instanceof Name) {
                continue;
            }

            $class = CodebaseTree::resolvedNameOf($node->class);

            if ($this->isRule($tree, $class)) {
                $rules[$class] = $class;
            }
        }

        return array_values($rules);
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  string  $class
     *
     * @phpstan-assert-if-true class-string<CodeValidator<mixed>> $class
     *
     * @return bool
     */
    private function isRule(CodebaseTree $tree, string $class): bool
    {
        $seen = 0;

        while (Option::fromValue($class)->isDefined() && $seen++ < 8) {
            if ($class === CodeValidator::class) {
                return true;
            }

            $declaration = $tree->classDeclaration($class);

            if (! $declaration instanceof Class_ || $declaration->extends === null) {
                return false;
            }

            $class = CodebaseTree::resolvedNameOf($declaration->extends);
        }

        return false;
    }

    /**
     * The fixture folders and files the nodes spell out: every string that names a place under Fixtures, from there on.
     *
     * @param  list<Node>  $nodes
     * @return list<string>
     */
    private static function fixturePathsIn(array $nodes): array
    {
        $paths = [];

        foreach (new NodeFinder()->findInstanceOf($nodes, String_::class) as $string) {
            $at = strpos($string->value, 'Fixtures/');

            if ($at === false) {
                continue;
            }

            $location = substr($string->value, $at);
            $colon = strpos($location, ':');
            $path = 'tests/'.rtrim($colon === false ? $location : substr($location, 0, $colon), '/');

            $paths[$path] = $path;
        }

        return array_values($paths);
    }

    /**
     * What the rule finds on the fixture files now, with the project's own folder taken off every path; none when the
     * rule cannot judge them or gives back something a fixture case cannot hold.
     *
     * @param  CodebaseTree  $tree
     * @param  class-string<CodeValidator<mixed>>  $rule
     * @param  list<mixed>  $settings
     * @param  list<string>  $paths
     * @return mixed
     */
    private function findingsNow(CodebaseTree $tree, string $rule, array $settings, array $paths): mixed
    {
        $root = $tree->root();

        $validator = new $rule(...$settings);
        $facts = [];

        foreach ($paths as $path) {
            foreach ($this->filesAt($tree, "{$root}/{$path}", $validator->fileNames()) as $file) {
                foreach ($tree->codeOf($file) as $code) {
                    $facts[$file] = $validator->collect(ParsedFile::fromCode($file, $code));
                }
            }
        }

        $found = $validator->validate($facts);

        return self::withoutRoot($found, "{$root}/");
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  string  $path
     * @param  non-empty-list<string>  $fileNames
     * @return list<string>
     */
    private function filesAt(CodebaseTree $tree, string $path, array $fileNames): array
    {
        $isFile = Option::fromValue(pathinfo($path, PATHINFO_EXTENSION))->isDefined();

        if ($isFile) {
            return [
                $path,
            ];
        }

        return array_map(static fn (TreeFile $file) => $file->path, $tree->textFilesUnder($path, $fileNames));
    }

    /**
     * @param  mixed  $value
     * @param  string  $root
     * @return mixed
     */
    private static function withoutRoot(mixed $value, string $root): mixed
    {
        if (is_string($value)) {
            return Str::remove($root, $value);
        }

        if (is_array($value)) {
            return array_map(self::withoutRoot(?, $root), $value);
        }

        if (is_object($value)) {
            throw new UnexpectedValueException('the rule finds objects');
        }

        return $value;
    }

    /**
     * The code that spells the value out.
     */
    private static function valueNode(mixed $value): Expr
    {
        if (is_array($value)) {
            $isList = array_is_list($value);
            $items = [];

            foreach ($value as $key => $item) {
                $keyNode = $isList ? null : self::valueNode($key);

                $items[] = new ArrayItem(self::valueNode($item), $keyNode);
            }

            return new Array_($items, ['kind' => Array_::KIND_SHORT]);
        }

        return match (true) {
            is_string($value) => new String_($value),
            is_int($value) => new Node\Scalar\Int_($value),
            is_float($value) => new Node\Scalar\Float_($value),
            is_bool($value) => new ConstFetch(new Name($value ? 'true' : 'false')),
            default => new ConstFetch(new Name('null')),
        };
    }

    /**
     * Moves the test classes that judge no rule to tests/Machinery/Architecture, with every reference to them.
     */
    private function moveRuleFreeTests(CodebaseTree $tree): void
    {
        if ($this->machineryMoves === []) {
            return;
        }

        new MoveClassesStep($this->machineryMoves, $tree->root())($tree);
    }

    /**
     * The rule as the test builds it, with every setting worked out from literals, the test's locals, base_path(),
     * dirname() and __DIR__: none when the test builds it plainly or not at all.
     *
     * @param  list<Node>  $bodies
     * @param  string  $rule
     * @param  string  $root
     * @param  Class_  $test
     * @return array{New_, list<mixed>}|null
     */
    private static function validateIn(array $bodies, string $rule, string $root, Class_ $test): array|null
    {
        foreach (new NodeFinder()->findInstanceOf($bodies, New_::class) as $new) {
            $isRule = $new->class instanceof Name && CodebaseTree::resolvedNameOf($new->class) === $rule;

            if (! $isRule || $new->args === []) {
                continue;
            }

            $locals = self::localsOf($bodies);
            $settings = [];
            $arguments = [];

            foreach ($new->args as $argument) {
                if (! $argument instanceof Arg || $argument->unpack) {
                    throw new UnexpectedValueException('it builds the rule with a spread');
                }

                $value = self::evaluated($argument->value, $locals, $root, $test);

                $settings[] = $value;

                $arguments[] = new Arg(self::settingNode($value, "{$root}/"), false, false, [], $argument->name);
            }

            return [
                new New_(new FullyQualified($rule), $arguments),
                $settings,
            ];
        }

        return null;
    }

    /**
     * The value each local of the bodies is given, by name, the last given winning.
     *
     * @param  list<Node>  $bodies
     * @return array<string, Expr>
     */
    private static function localsOf(array $bodies): array
    {
        $locals = [];

        foreach (new NodeFinder()->findInstanceOf($bodies, Assign::class) as $assignment) {
            if ($assignment->var instanceof Variable && is_string($assignment->var->name)) {
                $locals[$assignment->var->name] = $assignment->expr;
            }
        }

        return $locals;
    }

    /**
     * @param  Expr  $expression
     * @param  array<string, Expr>  $locals
     * @param  string  $root
     * @param  Class_  $test
     * @param  int  $depth
     * @return mixed
     */
    private static function evaluated(Expr $expression, array $locals, string $root, Class_ $test, int $depth = 0): mixed
    {
        if ($depth > self::MAX_DEPTH) {
            throw new UnexpectedValueException('a setting is built too deep');
        }

        $evaluator = new ConstExprEvaluator(
            static fn (Expr $segment) => self::evaluatedSegment($segment, $locals, $root, $test, $depth + 1),
        );

        return $evaluator->evaluateDirectly($expression);
    }

    /**
     * @param  Expr  $segment
     * @param  array<string, Expr>  $locals
     * @param  string  $root
     * @param  Class_  $test
     * @param  int  $depth
     * @return mixed
     */
    private static function evaluatedSegment(Expr $segment, array $locals, string $root, Class_ $test, int $depth): mixed
    {
        if ($segment instanceof Variable && is_string($segment->name) && isset($locals[$segment->name])) {
            return self::evaluated($locals[$segment->name], $locals, $root, $test, $depth);
        }

        if ($segment instanceof Node\Scalar\MagicConst\Dir) {
            return "{$root}/tests/Architecture";
        }

        $isClassConstant = $segment instanceof ClassConstFetch && $segment->class instanceof Name
            && in_array($segment->class->toLowerString(), [
                'self',
                'static',
            ], true) && $segment->name instanceof Identifier;

        if ($isClassConstant) {
            foreach ($test->getConstants() as $constants) {
                foreach ($constants->consts as $constant) {
                    if ($constant->name->toString() === $segment->name->toString()) {
                        return self::evaluated($constant->value, $locals, $root, $test, $depth);
                    }
                }
            }
        }

        if ($segment instanceof ClassConstFetch && $segment->class instanceof Name && $segment->name instanceof Identifier) {
            $class = CodebaseTree::resolvedNameOf($segment->class);
            $name = $segment->name->toString();

            if ($name === 'class') {
                return $class;
            }

            return constant("{$class}::{$name}");
        }

        if ($segment instanceof FuncCall && $segment->name instanceof Name) {
            $function = $segment->name->toLowerString();

            $arguments = array_map(
                static fn (Arg $argument) => self::evaluated($argument->value, $locals, $root, $test, $depth),
                array_filter($segment->args, static fn ($argument) => $argument instanceof Arg),
            );

            return match ($function) {
                'base_path' => $arguments === [] ? $root : "{$root}/".ltrim((string) $arguments[0], '/'),
                'dirname' => self::parentFolderOf($arguments),
                default => throw new UnexpectedValueException("a setting calls {$function}()"),
            };
        }

        throw new UnexpectedValueException('a setting is not a value it can work out');
    }

    /**
     * The folder dirname() gives for the evaluated arguments of a setting.
     *
     * @param  array<mixed>  $arguments
     * @return string
     */
    private static function parentFolderOf(array $arguments): string
    {
        $levels = (int) ($arguments[1] ?? 1);

        if ($levels < 1) {
            throw new UnexpectedValueException('a setting calls dirname() with fewer than one level');
        }

        return dirname((string) $arguments[0], $levels);
    }

    /**
     * The code that spells a setting out, a path inside the project written as base_path() of its relative part.
     */
    private static function settingNode(mixed $value, string $root): Expr
    {
        if (is_string($value) && str_starts_with($value, $root)) {
            return new FuncCall(new Name('base_path'), [new Arg(new String_(substr($value, strlen($root))))]);
        }

        if (is_array($value)) {
            $isList = array_is_list($value);
            $items = [];

            foreach ($value as $key => $item) {
                $keyNode = $isList ? null : self::valueNode($key);

                $items[] = new ArrayItem(self::settingNode($item, $root), $keyNode);
            }

            return new Array_($items, ['kind' => Array_::KIND_SHORT]);
        }

        return self::valueNode($value);
    }

    // ----------[ Tests ]----------

    /**
     * The tests-into-validators tool on one shared tree of fixture tests: a test that asserts the project keeps a rule
     * registers the rule, a test that asserts what a rule finds on fixtures becomes a fixture case, a tool proof hangs on
     * that case, a class with no test left is deleted, and a test the tool cannot read stays. Nothing is written.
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
                        'A rule the project must keep moves to the validators, a test that judges fixtures becomes a fixture case with its tool proof, a class with no test left is deleted and a test the tool cannot read stays',
                        new TestValidatorMover(
                            'Tests\\Fixtures\\TestsIntoValidators\\Engine\\SampleTester',
                            'tests/Fixtures/TestsIntoValidators/Tests',
                            'Tests\\Fixtures\\TestsIntoValidators\\Tests',
                        ),
                        [
                            'tests/Fixtures/TestsIntoValidators/Engine/SampleTester.php',
                            'tests/Fixtures/TestsIntoValidators/Validators/LineLengthValidator.php',
                            'tests/Fixtures/TestsIntoValidators/Validators/ShoutValidator.php',
                            'tests/Fixtures/TestsIntoValidators/Validators/SilentValidator.php',
                            'tests/Fixtures/TestsIntoValidators/Tests/LineLengthTest.php',
                            'tests/Fixtures/TestsIntoValidators/Tests/ShoutTest.php',
                        ],
                    ),
                ];
            }
        };
    }
}
