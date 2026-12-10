<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Generator;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Use_;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Exceptions\TestMoveRefused;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\SkipsFailures;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Lays out the bottom of every validator in two sections: its fixtures() under a Fixtures divider, then its tests()
 * under a Tests divider. Each architecture test under tests/Machinery/Architecture moves into the validator it tests as
 * that tests(): its constants, properties and methods, as written, become an anonymous class extending
 * ArchitectureValidatorTestCase, its class comment the comment of tests(), and its file is deleted. A test that cannot
 * move is printed on stderr with why, and stays.
 */
final class ValidatorTestSections extends RefactorTool implements SkipsFailures
{
    private const string TESTS_FOLDER = 'tests/Machinery/Architecture';

    private const string TESTS_NAMESPACE = 'Tests\\Machinery\\Architecture';

    /**
     * The folders of the rules: the validators, and the scans that are rules too.
     */
    private const array RULE_FOLDERS = ['tests/Architecture/Validators', 'tests/Architecture/Support'];

    private const string VALIDATORS_NAMESPACE = 'Tests\\Architecture\\Validators';

    private const string SCANS_NAMESPACE = 'Tests\\Architecture\\Support';

    private const string TESTER = 'tests/Architecture/Engine/ArchitectureTester.php';

    private const string TEST_BASE = 'Tests\\Architecture\\TestCase';

    private const string VALIDATOR_TEST_CASE = 'Tests\\Architecture\\Engine\\ArchitectureValidatorTestCase';

    private const string FIXTURES_DIVIDER = '    // ----------[ Fixtures ]----------';

    private const string TESTS_DIVIDER = '    // ----------[ Tests ]----------';

    /**
     * The methods a moved test may call on itself beside its own and the assertions: what the validator test case
     * gives it.
     */
    private const array CASE_METHODS = [
        'locationsOf', 'validatorFaults', 'validatorFindings', 'findingsAfterTool', 'faultLines', 'modelPaths',
        'addToAssertionCount', 'fail', 'markTestSkipped', 'markTestIncomplete',
    ];

    /**
     * The properties a moved test may read on itself beside its own: what the validator test case gives it.
     */
    private const array CASE_PROPERTIES = ['validator', 'app'];

    /**
     * The tests that move, by the validator each moves into.
     *
     * @var array<string, TreeFile>
     */
    private array $testsByValidator = [];

    /**
     * The rules the tester only walks that gain tests, so they move into the list of rules it judges.
     *
     * @var list<string>
     */
    private array $promoted = [];

    protected function steps(): array
    {
        return [
            $this->pickTests(...),
            $this->layOutValidators(...),
        ];
    }

    /**
     * Finds the validator of every machinery test, and leaves out each test that cannot move.
     */
    private function pickTests(CodebaseTree $tree): void
    {
        $folder = $tree->root().'/'.self::TESTS_FOLDER;
        $tester = $tree->codeOf($tree->root().'/'.self::TESTER);
        $tests = array_filter(
            iterator_to_array($tree->files('namespace '.self::TESTS_NAMESPACE.';'), false),
            static fn (TreeFile $file): bool => dirname($file->path) === $folder,
        );

        $this->eachFile($tests, fn (TreeFile $file) => $this->pickTest($tree, $file, $tester));
    }

    private function pickTest(CodebaseTree $tree, TreeFile $file, string $tester): void
    {
        $class = self::classIn($file);
        $base = $class->extends?->getAttribute('resolvedName')?->toString() ?? '';

        if ($base !== self::TEST_BASE) {
            throw TestMoveRefused::otherBase($base);
        }

        $validator = self::validatorOf($class, $tester);
        $short = ClassNameText::shortName($validator);

        $declared = $tree->classDeclaration($validator);
        $testClass = $class->namespacedName?->toString() ?? '';

        if (self::holdsTestsOf($tree, $validator, $class)) {
            $tree->declaringFileOf($testClass)?->delete();

            return;
        }

        if ($declared === null || $declared->getMethod('tests') !== null || isset($this->testsByValidator[$validator])) {
            throw TestMoveRefused::alreadyHolds($short, 'tests');
        }

        self::assertMovable($class);
        $this->testsByValidator[$validator] = $file;

        if (! str_contains(self::listOf($tester, 'VALIDATORS'), "{$short}::class")) {
            $this->promoted[] = $short;
        }
    }

    /**
     * Whether the validator already holds this test's tests, as a run that moved it left them: the test is then gone
     * but for its file.
     */
    private static function holdsTestsOf(CodebaseTree $tree, string $validator, Class_ $class): bool
    {
        $file = $tree->declaringFileOf($validator);
        $tests = array_filter($class->getMethods(), static fn (ClassMethod $method): bool => self::isTest($method));
        $first = array_values($tests)[0] ?? null;

        if ($file === null || $first === null) {
            return false;
        }

        $code = $tree->codeOf($file->path);

        return str_contains($code, self::TESTS_DIVIDER) && str_contains($code, "function {$first->name->toString()}(");
    }

    private static function isTest(ClassMethod $method): bool
    {
        return str_starts_with($method->name->toString(), 'test_');
    }

    /**
     * The text of one of the tester's lists of rules, from its name to its closing bracket.
     */
    private static function listOf(string $tester, string $name): string
    {
        $start = strpos($tester, "private const array {$name} = [");

        if ($start === false) {
            return '';
        }

        return substr($tester, $start, strpos($tester, '];', $start) - $start);
    }

    /**
     * Rewrites every validator with its fixtures and tests at its bottom, each under its divider, and deletes each test
     * that moved in.
     */
    private function layOutValidators(CodebaseTree $tree): void
    {
        $targets = array_map(
            static fn (string $validator): string => 'class '.ClassNameText::shortName($validator).' ',
            array_keys($this->testsByValidator),
        );
        $validators = $this->ruleFiles($tree, ['public function fixtures(', ...$targets]);

        $this->eachFile($validators, fn (TreeFile $file) => $this->layOut($tree, $file));
        $this->promote($tree);
    }

    /**
     * The files of the rule folders that mention one of the words, each kept by the tree once a step changed it.
     *
     * @param  list<string>  $words
     * @return Generator<int, TreeFile>
     */
    private function ruleFiles(CodebaseTree $tree, array $words): Generator
    {
        $folders = array_map(static fn (string $folder): string => $tree->root().'/'.$folder, self::RULE_FOLDERS);

        foreach ($tree->files($words) as $file) {
            if (in_array(dirname($file->path), $folders, true)) {
                yield $file;
            }
        }
    }

    /**
     * Moves each walked-only rule that gained tests from the tester's list of scans to its list of rules it judges.
     */
    private function promote(CodebaseTree $tree): void
    {
        $file = $tree->textFile($tree->root().'/'.self::TESTER);
        $code = $file->committedCode();
        $rules = self::listOf($code, 'VALIDATORS');

        foreach ($this->promoted as $short) {
            $code = str_replace(self::listOf($code, 'FACT_SCANS'), str_replace("        {$short}::class,\n", '', self::listOf($code, 'FACT_SCANS')), $code);
            $rules = self::listOf($code, 'VALIDATORS');
            $code = str_replace($rules, "{$rules}    {$short}::class,\n    ", $code);
        }

        $file->rewriteText($code);
    }

    private function layOut(CodebaseTree $tree, TreeFile $file): void
    {
        $class = self::classIn($file);
        $validator = $class->namespacedName?->toString() ?? '';
        $test = $this->testsByValidator[$validator] ?? null;
        $code = $tree->codeOf($file->path);
        $fixtures = $class->getMethod('fixtures');
        $tests = $class->getMethod('tests');

        if ($fixtures === null && $tests === null && $test === null) {
            return;
        }

        $imports = $test === null ? [] : self::importsFor($file, $test, ClassNameText::shortName($validator));
        $testsText = $test === null ? self::textOf($code, $tests) : self::testsMethodOf($tree, $test);
        $kept = self::withoutMembers($code, array_values(array_filter([$fixtures, $tests])), $class);
        $tail = self::section(self::FIXTURES_DIVIDER, self::textOf($code, $fixtures))
            .self::section(self::TESTS_DIVIDER, $testsText);
        $laidOut = self::withImports($kept['before'], $imports).rtrim($kept['body'])."\n".$tail.$kept['after'];

        $file->rewriteText($laidOut);

        if ($test !== null) {
            $testClass = self::classIn($test)->namespacedName?->toString() ?? '';
            $tree->declaringFileOf($testClass)?->delete();
        }
    }

    // ----------[ The test that moves ]----------

    private static function classIn(TreeFile $file): Class_
    {
        $classes = $file->nodesOf(Class_::class);

        return $classes[0] ?? throw TestMoveRefused::noValidator();
    }

    /**
     * The validator the test tests: the one it names, or among several the one named as the test is.
     */
    private static function validatorOf(Class_ $class, string $tester): string
    {
        $named = [];
        $registered = self::listOf($tester, 'VALIDATORS').self::listOf($tester, 'FACT_SCANS');

        foreach (TreeFile::findIn($class, static fn (Node $node): bool => $node instanceof Name) as $name) {
            $resolved = $name->getAttribute('resolvedName')?->toString() ?? '';
            $namespace = ClassNameText::namespaceOf($resolved);
            $isRule = in_array($namespace, [self::VALIDATORS_NAMESPACE, self::SCANS_NAMESPACE], true);
            $short = ClassNameText::shortName($resolved);

            if ($isRule && str_contains($registered, "    {$short}::class,")) {
                $named[$resolved] = true;
            }
        }

        $validators = array_keys($named);

        if ($validators === []) {
            throw TestMoveRefused::noValidator();
        }

        if (count($validators) === 1) {
            return $validators[0];
        }

        $stem = substr($class->name?->toString() ?? '', 0, -strlen('Test'));
        $own = array_values(array_filter($validators, static fn (string $validator): bool => self::isNamedAs($validator, $stem)));

        return $own[0] ?? throw TestMoveRefused::severalValidators($validators);
    }

    private static function isNamedAs(string $validator, string $stem): bool
    {
        $short = ClassNameText::shortName($validator);
        $name = substr($short, 0, -strlen(str_ends_with($short, 'Scan') ? 'Scan' : 'Validator'));
        $singular = str_ends_with($stem, 'ies') ? substr($stem, 0, -3).'y' : rtrim($stem, 's');

        return $name === $stem || $name === $singular;
    }

    /**
     * Refuses a test that needs what only an application test case has, or whose text would change when indented.
     */
    private static function assertMovable(Class_ $class): void
    {
        $methods = array_map(static fn (ClassMethod $method): string => $method->name->toString(), $class->getMethods());
        $properties = [];

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $declared) {
                $properties[] = $declared->name->toString();
            }
        }

        foreach (['setUp', 'tearDown', 'setUpBeforeClass', 'tearDownAfterClass'] as $hook) {
            if (in_array($hook, $methods, true)) {
                throw TestMoveRefused::needsTestCase("{$hook}()");
            }
        }

        if (array_intersect($properties, self::CASE_PROPERTIES) !== []) {
            throw TestMoveRefused::needsTestCase('a property the validator test case declares');
        }

        $own = $class->namespacedName?->toString() ?? '';

        foreach (TreeFile::findIn($class, static fn (Node $node): bool => true) as $node) {
            self::assertAvailable($node, $methods, $properties);
            self::assertNoNeighbour($node, $own);
        }
    }

    /**
     * Refuses a name of another class of the tests' own namespace, which the validator's namespace would not find.
     */
    private static function assertNoNeighbour(Node $node, string $own): void
    {
        $resolved = $node instanceof Name ? $node->getAttribute('resolvedName')?->toString() ?? '' : '';
        $isNeighbour = $resolved !== $own && ClassNameText::namespaceOf($resolved) === self::TESTS_NAMESPACE;

        if ($isNeighbour) {
            throw TestMoveRefused::needsTestCase($resolved);
        }
    }

    /**
     * @param  list<string>  $methods
     * @param  list<string>  $properties
     */
    private static function assertAvailable(Node $node, array $methods, array $properties): void
    {
        $isOnItself = ($node instanceof MethodCall || $node instanceof PropertyFetch)
            && $node->var instanceof Variable && $node->var->name === 'this';
        $isOnClass = $node instanceof StaticCall && $node->class instanceof Name
            && in_array($node->class->toLowerString(), ['self', 'static', 'parent'], true);
        $member = ($node instanceof MethodCall || $node instanceof PropertyFetch || $node instanceof StaticCall)
            && $node->name instanceof Identifier ? $node->name->toString() : null;

        $isIndentedText = in_array($node->getAttribute('kind'), [String_::KIND_HEREDOC, String_::KIND_NOWDOC], true);

        if ($node instanceof String_ && $node->getStartLine() !== $node->getEndLine() && ! $isIndentedText) {
            throw TestMoveRefused::multiLineString($node->getStartLine());
        }

        if ($isOnClass && $node->class->toLowerString() === 'parent') {
            throw TestMoveRefused::needsTestCase('parent::'.($member ?? ''));
        }

        if ($node instanceof PropertyFetch && $isOnItself && ! in_array($member, [...$properties, ...self::CASE_PROPERTIES], true)) {
            throw TestMoveRefused::needsTestCase("\$this->{$member}");
        }

        $isCall = ($node instanceof MethodCall && $isOnItself) || $isOnClass;

        if ($isCall && $member !== null && ! self::isAvailableMethod($member, $methods)) {
            throw TestMoveRefused::needsTestCase("{$member}()");
        }
    }

    /**
     * @param  list<string>  $methods
     */
    private static function isAvailableMethod(string $method, array $methods): bool
    {
        return in_array($method, $methods, true)
            || in_array($method, self::CASE_METHODS, true)
            || str_starts_with($method, 'assert');
    }

    // ----------[ The text written ]----------

    /**
     * The tests() method that gives the test's members as an anonymous validator test case.
     */
    private static function testsMethodOf(CodebaseTree $tree, TreeFile $test): string
    {
        $class = self::classIn($test);
        $code = $tree->codeOf($test->path);
        $first = $class->stmts[0] ?? null;
        $last = $class->stmts[count($class->stmts) - 1] ?? null;
        $members = $first === null || $last === null ? '' : self::indented(self::linesOf($code, $first, $last), 8);
        $comment = self::commentOf($class);

        return $comment
            ."    public function tests(): ArchitectureValidatorTestCase\n"
            ."    {\n"
            ."        return new class(\$this) extends ArchitectureValidatorTestCase\n"
            ."        {\n"
            .$members
            ."        };\n"
            ."    }\n";
    }

    /**
     * The test class's comment as the comment of tests(), without its @-lines.
     */
    private static function commentOf(Class_ $class): string
    {
        $text = $class->getDocComment()?->getText() ?? "/**\n * The rule's own tests.\n */";
        $lines = [];

        foreach (explode("\n", $text) as $line) {
            $line = trim($line);

            if (! str_starts_with($line, '* @')) {
                $lines[] = ($line === '/**' ? '    ' : '     ').$line;
            }
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * The whole lines from the first node's comment to the last node's end, newline included.
     */
    private static function linesOf(string $code, Node $first, Node $last): string
    {
        $comments = $first->getComments();
        $start = $comments === [] ? $first->getStartFilePos() : $comments[0]->getStartFilePos();
        $lineStart = strrpos(substr($code, 0, $start), "\n");
        $from = $lineStart === false ? 0 : $lineStart + 1;
        $lineEnd = strpos($code, "\n", $last->getEndFilePos());
        $to = $lineEnd === false ? strlen($code) : $lineEnd + 1;

        return substr($code, $from, $to - $from);
    }

    /**
     * The method's whole lines, or nothing for no method.
     */
    private static function textOf(string $code, ClassMethod|null $method): string
    {
        return $method === null ? '' : self::linesOf($code, $method, $method);
    }

    private static function indented(string $text, int $spaces): string
    {
        $lines = explode("\n", $text);
        $indent = str_repeat(' ', $spaces);

        return implode("\n", array_map(static fn (string $line): string => $line === '' ? '' : $indent.$line, $lines));
    }

    /**
     * The text under its divider; a divider the method's own comments carried from its last place is dropped.
     */
    private static function section(string $divider, string $text): string
    {
        $lines = explode("\n", $text);
        $kept = array_filter($lines, static fn (string $line): bool => ! in_array($line, [self::FIXTURES_DIVIDER, self::TESTS_DIVIDER], true));
        $method = ltrim(implode("\n", $kept), "\n");

        return $method === '' ? '' : "\n{$divider}\n\n{$method}";
    }

    /**
     * The code split around the class body with the members cut out of it and the dividers gone: the code before the
     * body's first member, the body, and the closing brace with what follows.
     *
     * @param  list<ClassMethod>  $members
     * @return array{before: string, body: string, after: string}
     */
    private static function withoutMembers(string $code, array $members, Class_ $class): array
    {
        $open = strpos($code, '{', $class->name?->getEndFilePos() ?? $class->getStartFilePos());
        $close = $class->getEndFilePos();
        $body = substr($code, $open + 1, $close - $open - 1);

        foreach ($members as $member) {
            $body = str_replace(self::linesOf($code, $member, $member), '', $body);
        }

        foreach ([self::FIXTURES_DIVIDER, self::TESTS_DIVIDER] as $divider) {
            $body = str_replace("{$divider}\n", '', $body);
        }

        while (str_contains($body, "\n\n\n")) {
            $body = str_replace("\n\n\n", "\n\n", $body);
        }

        return ['before' => substr($code, 0, $open + 1), 'body' => $body, 'after' => substr($code, $close)];
    }

    /**
     * The imports the moved test needs in the validator's file: each the members use and the file lacks.
     *
     * @return list<string> import lines
     */
    private static function importsFor(TreeFile $validator, TreeFile $test, string $validatorName): array
    {
        $members = self::membersText($test);
        $known = $validator->imports();
        $lines = ['use '.self::VALIDATOR_TEST_CASE.';'];

        foreach ($test->nodesOf(Use_::class) as $import) {
            foreach ($import->uses as $use) {
                $class = $use->name->toString();
                $short = $use->getAlias()->toString();
                $isFunction = $import->type === Use_::TYPE_FUNCTION;

                if ($class === self::TEST_BASE || $short === $validatorName || ! self::mentions($members, $short)) {
                    continue;
                }

                $already = $known[strtolower($short)] ?? null;

                if ($already !== null && $already !== $class) {
                    throw TestMoveRefused::importClash($short, $class);
                }

                if ($already === null) {
                    $lines[] = ($isFunction ? 'use function ' : 'use ').$class.($short !== ClassNameText::shortName($class) ? " as {$short}" : '').';';
                }
            }
        }

        return array_values(array_unique($lines));
    }

    private static function membersText(TreeFile $test): string
    {
        $class = self::classIn($test);
        $first = $class->stmts[0] ?? null;
        $last = $class->stmts[count($class->stmts) - 1] ?? null;

        return $first === null || $last === null ? '' : self::linesOf($test->committedCode(), $first, $last);
    }

    /**
     * Whether the word stands in the text as a whole name, not as part of a longer one.
     */
    private static function mentions(string $text, string $word): bool
    {
        $at = strpos($text, $word);

        while ($at !== false) {
            $before = $at === 0 ? ' ' : $text[$at - 1];
            $afterAt = $at + strlen($word);
            $after = $afterAt >= strlen($text) ? ' ' : $text[$afterAt];

            if (! self::isNamePart($before) && $before !== '\\' && ! self::isNamePart($after)) {
                return true;
            }

            $at = strpos($text, $word, $at + 1);
        }

        return false;
    }

    private static function isNamePart(string $character): bool
    {
        return ctype_alnum($character) || $character === '_' || $character === '$';
    }

    /**
     * The code before the class body with the imports added after its last import.
     *
     * @param  list<string>  $imports
     */
    private static function withImports(string $before, array $imports): string
    {
        $missing = array_values(array_filter($imports, static fn (string $line): bool => ! str_contains($before, "\n{$line}\n")));

        if ($missing === []) {
            return $before;
        }

        $lastImport = strrpos($before, "\nuse ");
        $at = $lastImport === false ? strpos($before, ";\n", strpos($before, 'namespace ')) + 2 : strpos($before, "\n", $lastImport + 1) + 1;

        return substr($before, 0, $at).implode("\n", $missing)."\n".substr($before, $at);
    }
}
