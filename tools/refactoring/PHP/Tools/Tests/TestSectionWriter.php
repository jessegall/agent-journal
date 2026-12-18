<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Tests;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Generator;
use Illuminate\Support\Str;
use Override;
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
use Tools\Refactoring\PHP\Support\Exceptions\FileNotThere;
use Tools\Refactoring\PHP\Support\Exceptions\TestMoveRefused;
use Tools\Refactoring\PHP\Support\FailureSkipper;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TestHome;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Lays out the bottom of every class of a test home: its tests() under a Tests divider, with the class's fixtures() moved
 * into the anonymous test class. Each test class of the home moves into the class it tests as that tests(), and its
 * file is deleted. A test that cannot move is printed on stderr with why, and stays.
 */
abstract class TestSectionWriter extends RefactorTool implements FailureSkipper
{
    /**
     * The fixtures divider.
     */
    private const string FIXTURES_DIVIDER = '    // ----------[ Fixtures ]----------';

    /**
     * The tests divider.
     */
    private const string TESTS_DIVIDER = '    // ----------[ Tests ]----------';

    /**
     * The methods a moved test may call on itself beside its own and the assertions: what the validator test case
     * gives it.
     */
    private const array CASE_METHODS = [
        'locationsOf',
        'validatorFaults',
        'validatorFindings',
        'findingsAfterTool',
        'faultLines',
        'modelPaths',
        'fail',
        'markTestSkipped',
        'markTestIncomplete',
    ];

    /**
     * The properties a moved test may read on itself beside its own: what the validator test case gives it.
     */
    private const array CASE_PROPERTIES = [
        'validator',
        'app',
    ];

    /**
     * The tests that move, by the validator each moves into.
     *
     * @var array<string, TreeFile>
     */
    private array $testsByValidator = [];

    /**
     * The registry's lists of the classes that hold tests, as text.
     */
    private string $registered;

    /**
     * The rules the tester only walks that gain tests, so they move into the list of rules it judges.
     *
     * @var list<string>
     */
    private array $promoted = [];

    /**
     * Where the classes keep their tests and where their old tests come from.
     */
    abstract protected function home(): TestHome;

    /**
     * {@inheritDoc}
     */
    #[Override]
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
        $folder = $tree->root().'/'.$this->home()->testsFolder;
        $registry = $tree->root().'/'.$this->home()->registry;
        $tester = $tree->codeOf($registry)->getOrThrow(FileNotThere::file($registry));

        $this->registered = self::listsOf($tester, $this->home()->registryLists);

        $tests = array_filter(
            iterator_to_array($tree->files('namespace '.$this->home()->testsNamespace.';'), false),
            static fn (TreeFile $file): bool => dirname($file->path) === $folder,
        );

        $this->eachFile($tests, $this->pickTest($tree, ?, $tester));
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  string  $tester
     * @return void
     */
    private function pickTest(CodebaseTree $tree, TreeFile $file, string $tester): void
    {
        $class = self::classIn($file);
        $extended = Option::fromValue($class->extends?->getAttribute('resolvedName')?->toString());
        $base = $extended->getOrThrow(TestMoveRefused::extendsNothing());

        if (! in_array($base, $this->home()->bases, true)) {
            throw TestMoveRefused::wrongBase($base);
        }

        $validator = $this->validatorOf($class, $tester);
        $short = ClassNameText::shortName($validator);

        $declared = $tree->classDeclaration($validator);

        if (self::holdsTestsOf($tree, $validator, $class)) {
            self::deleteFileOf($tree, $class);

            return;
        }

        if ($declared === null || $declared->getMethod('tests') !== null || isset($this->testsByValidator[$validator])) {
            throw TestMoveRefused::alreadyHolds($short, 'tests');
        }

        $this->assertMovable($class);

        $target = $tree->declaringFileOf($validator);

        // An import the validator holds under the same name refuses the move here, so the validator is still laid out.
        if ($target !== null) {
            $this->importsFor($target, $file, $short);
        }

        $this->testsByValidator[$validator] = $file;

        $entry = " {$short}::class,";

        foreach ($this->home()->judgedList as $judged) {
            $isJudged = self::listOf($tester, $judged)->map(str_contains(?, $entry))->getOrElse(false);

            if (! $isJudged) {
                $this->promoted[] = $short;
            }
        }
    }

    /**
     * Deletes the file that declares the class, when it has a name and a file.
     */
    private static function deleteFileOf(CodebaseTree $tree, Class_ $class): void
    {
        foreach (Option::fromValue($class->namespacedName?->toString()) as $name) {
            $tree->declaringFileOf($name)?->delete();
        }
    }

    /**
     * Whether the code holds the tests section and the function.
     */
    private static function holdsTestsSection(string $code, string $function): bool
    {
        return str_contains($code, self::TESTS_DIVIDER) && str_contains($code, $function);
    }

    /**
     * Whether the validator already holds this test's tests, as a run that moved it left them: the test is then gone
     * but for its file.
     */
    private static function holdsTestsOf(CodebaseTree $tree, string $validator, Class_ $class): bool
    {
        $file = $tree->declaringFileOf($validator);
        $tests = array_filter($class->getMethods(), self::isTest(?));
        $first = array_values($tests)[0] ?? null;

        if ($file === null || $first === null) {
            return false;
        }

        $function = "function {$first->name->toString()}(";

        return $tree->codeOf($file->path)->filter(self::holdsTestsSection(?, $function))->isDefined();
    }

    /**
     * @param  ClassMethod  $method
     * @return bool
     */
    private static function isTest(ClassMethod $method): bool
    {
        return str_starts_with($method->name->toString(), 'test_');
    }

    /**
     * The text of one of the tester's lists of rules, from its name to its closing bracket; none when it has no such
     * list.
     *
     * @param  string  $tester
     * @param  string  $name
     * @return Option<string>
     */
    private static function listOf(string $tester, string $name): Option
    {
        $start = strpos($tester, "const array {$name} = [");

        if ($start === false) {
            return new None();
        }

        $length = strpos($tester, '];', $start) - $start;

        return new Some(substr($tester, $start, $length));
    }

    /**
     * The text of the tester's lists of these names that it holds, one after another.
     *
     * @param  string  $tester
     * @param  list<string>  $names
     * @return string
     */
    private static function listsOf(string $tester, array $names): string
    {
        $lists = [];

        foreach ($names as $name) {
            foreach (self::listOf($tester, $name) as $list) {
                $lists[] = $list;
            }
        }

        return implode($lists);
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

        $validators = $this->ruleFiles($tree, ['class ', ...$targets]);

        $this->eachFile($validators, $this->layOut($tree, ?));

        $this->promote($tree);
    }

    /**
     * The files of the rule folders that mention one of the words, each kept by the tree once a step changed it.
     *
     * @param  CodebaseTree  $tree
     * @param  list<string>  $words
     * @return Generator<int, TreeFile>
     */
    private function ruleFiles(CodebaseTree $tree, array $words): Generator
    {
        $folders = array_map(static fn (string $folder): string => $tree->root().'/'.$folder, $this->home()->targetFolders);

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
        if ($this->promoted === []) {
            return;
        }

        $file = $tree->textFile($tree->root().'/'.$this->home()->registry);
        $code = $file->committedCode();

        foreach ($this->promoted as $short) {
            foreach (self::listOf($code, 'FACT_SCANS') as $scans) {
                $code = str_replace($scans, Str::remove("        {$short}::class,\n", $scans), $code);
            }

            foreach (self::listOf($code, 'VALIDATORS') as $rules) {
                $code = str_replace($rules, "{$rules}    {$short}::class,\n    ", $code);
            }
        }

        $file->rewriteText($code);
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @return void
     */
    private function layOut(CodebaseTree $tree, TreeFile $file): void
    {
        if ($file->isDeleted()) {
            return;
        }

        $class = self::classIn($file);

        foreach (Option::fromValue($class->namespacedName?->toString()) as $validator) {
            $this->layOutClass($tree, $file, $class, $validator);
        }
    }

    /**
     * Lays out the named class of the file with its fixtures and tests at its bottom, and deletes the test that moved
     * in.
     */
    private function layOutClass(CodebaseTree $tree, TreeFile $file, Class_ $class, string $validator): void
    {
        $test = $this->testsByValidator[$validator] ?? null;
        $code = $tree->codeOf($file->path)->getOrThrow(FileNotThere::file($file->path));
        $fixtures = $class->getMethod('fixtures');
        $tests = $class->getMethod('tests');
        $isRegistered = str_contains($this->registered, ' '.ClassNameText::shortName($validator).'::class,');
        $needsTests = $tests === null && $test === null && ! $class->isAbstract() && $this->isOwner($tree, $class);

        if (! $isRegistered && ! $needsTests && $fixtures === null && $tests === null && $test === null) {
            return;
        }

        $imports = $test === null ? [] : $this->importsFor($file, $test, ClassNameText::shortName($validator));

        $testsText = match (true) {
            $test !== null => new Some($this->testsMethodOf($tree, $test, $file->path)),
            $needsTests => new Some($this->emptyTestsMethod()),
            default => self::textOf($code, $tests),
        };

        $imports = $needsTests ? ['use '.$this->home()->testCase.';'] : $imports;
        $kept = self::withoutMembers($code, array_values(array_filter([$fixtures, $tests])), $class, $this->dividers());
        $first = array_values(array_filter($class->getMethods(), self::isDeclaredMember(...)))[0] ?? null;

        if ($isRegistered && $first !== null) {
            $kept['body'] = $this->withBodyDivider($kept['body'], $this->withoutDividers(self::linesOf($code, $first, $first)));
        }

        $fixturesText = self::textOf($code, $fixtures)->map($this->withoutDividers(...));
        $owner = ClassNameText::shortName($validator);
        $withFixtures = $testsText->map($this->withFixturesInside(?, $owner, $fixturesText));
        $tail = $withFixtures->flatMap(self::section(self::TESTS_DIVIDER, ?));

        $laidOut = [
            self::withImports($kept['before'], $imports),
            rtrim($kept['body']),
            "\n",
            ...$tail,
            $kept['after'],
        ];

        $file->rewriteText(implode($laidOut));

        if ($test !== null) {
            self::deleteFileOf($tree, self::classIn($test));
        }
    }

    /**
     * The tests() text with the class's own fixtures() moved into its anonymous test class, first among its members:
     * $this becomes the class the tests are of, and so does self. A class without fixtures keeps its text.
     *
     * @param  string  $testsText
     * @param  string  $owner
     * @param  Option<string>  $fixtures
     * @return string
     */
    private function withFixturesInside(string $testsText, string $owner, Option $fixtures = new None()): string
    {
        foreach ($fixtures as $fixturesText) {
            return $this->withFixturesTextInside($testsText, $owner, $fixturesText);
        }

        return $testsText;
    }

    /**
     * The tests() text with the fixtures() text moved into its anonymous test class.
     */
    private function withFixturesTextInside(string $testsText, string $owner, string $fixturesText): string
    {
        $owned = [
            'public function fixtures(',
            '$this->validator',
            "new {$owner}(",
            "new {$owner}(",
            "{$owner}::",
            "{$owner}::",
        ];

        $moved = str_replace([
            'public static function fixtures(',
            '$this',
            'new self(',
            'new static(',
            'self::',
            'static::',
        ], $owned, $fixturesText);

        $members = self::indented(rtrim($moved, "\n"), 8)."\n";
        $testCase = ClassNameText::shortName($this->home()->testCase);
        $empty = "extends {$testCase} {};";

        if (str_contains($testsText, $empty)) {
            return str_replace($empty, "extends {$testCase}\n        {\n{$members}        };", $testsText);
        }

        $opening = "extends {$testCase}\n        {\n";
        $at = strpos($testsText, $opening);

        if ($at === false) {
            return $testsText;
        }

        $after = $at + strlen($opening);

        return substr($testsText, 0, $after).$members."\n".substr($testsText, $after);
    }

    /**
     * Whether the class is one of the home's kind: it extends the home's base, at any depth.
     */
    private function isOwner(CodebaseTree $tree, Class_ $class): bool
    {
        $parent = $class->extends?->getAttribute('resolvedName')?->toString();

        while ($parent !== null) {
            if ($parent === $this->home()->ownerBase) {
                return true;
            }

            $declared = $tree->classDeclaration($parent);
            $parent = $declared instanceof Class_ ? $declared->extends?->getAttribute('resolvedName')?->toString() : null;
        }

        return false;
    }

    /**
     * A tests() whose test case holds no test yet, for a class that has none.
     */
    private function emptyTestsMethod(): string
    {
        $home = $this->home();
        $testCase = ClassNameText::shortName($home->testCase);
        $modifiers = $home->isStatic ? 'public static' : 'public';
        $made = $home->isStatic ? 'new class' : 'new class($this)';

        return "    /**\n"
            ."     * Its own tests, for what its fixtures cannot say: none written yet.\n"
            ."     */\n"
            ."    {$modifiers} function tests(): {$testCase}\n"
            ."    {\n"
            ."        return {$made} extends {$testCase} {};\n"
            ."    }\n";
    }

    /**
     * Whether the method is the class's own, not one of its two sections at the bottom.
     */
    private static function isDeclaredMember(ClassMethod $method): bool
    {
        return ! in_array($method->name->toString(), ['fixtures', 'tests'], true);
    }

    /**
     * @return list<string>
     */
    private function dividers(): array
    {
        return [
            self::FIXTURES_DIVIDER,
            self::TESTS_DIVIDER,
            $this->home()->bodyDivider,
        ];
    }

    /**
     * The text with no divider line, and no blank line left at its start.
     */
    private function withoutDividers(string $text): string
    {
        $lines = array_filter(explode("\n", $text), fn (string $line): bool => ! in_array($line, $this->dividers(), true));

        return ltrim(implode("\n", $lines), "\n");
    }

    /**
     * The class body with the home's divider above its first method.
     */
    private function withBodyDivider(string $body, string $firstMethod): string
    {
        $at = strpos($body, $firstMethod);

        if ($at === false) {
            return $body;
        }

        return substr($body, 0, $at).$this->home()->bodyDivider."\n\n".substr($body, $at);
    }

    // ----------[ The test that moves ]----------

    /**
     * @param  TreeFile  $file
     * @return Class_
     */
    private static function classIn(TreeFile $file): Class_
    {
        $classes = $file->nodesOf(Class_::class);

        return $classes[0] ?? throw TestMoveRefused::noValidator();
    }

    /**
     * The validator the test tests: the one it names, or among several the one named as the test is.
     */
    private function validatorOf(Class_ $class, string $tester): string
    {
        $named = [];
        $registered = self::listsOf($tester, $this->home()->registryLists);

        foreach (TreeFile::findIn($class, static fn (Node $node): bool => $node instanceof Name) as $name) {
            foreach (Option::fromValue($name->getAttribute('resolvedName')?->toString()) as $resolved) {
                $namespace = ClassNameText::namespaceOf($resolved);
                $isRule = in_array($namespace, $this->home()->targetNamespaces, true);
                $short = ClassNameText::shortName($resolved);

                if ($isRule && str_contains($registered, " {$short}::class,")) {
                    $named[$resolved] = true;
                }
            }
        }

        $validators = array_keys($named);

        if ($validators === []) {
            throw TestMoveRefused::noValidator();
        }

        if (count($validators) === 1) {
            return $validators[0];
        }

        foreach (Option::fromValue($class->name?->toString()) as $testName) {
            $stem = substr($testName, 0, -strlen('Test'));
            $local = array_values(array_filter($validators, $this->isNamedAs(?, $stem)));

            foreach (Option::fromArraysValue($local, 0) as $validator) {
                return $validator;
            }
        }

        throw TestMoveRefused::severalValidators($validators);
    }

    /**
     * @param  string  $validator
     * @param  string  $stem
     * @return bool
     */
    private function isNamedAs(string $validator, string $stem): bool
    {
        $short = ClassNameText::shortName($validator);
        $singular = str_ends_with($stem, 'ies') ? substr($stem, 0, -3).'y' : rtrim($stem, 's');

        foreach ($this->home()->targetSuffixes as $suffix) {
            $bare = str_ends_with($stem, $suffix) ? substr($stem, 0, -strlen($suffix)) : $stem;

            if (in_array($short, ["{$stem}{$suffix}", "{$singular}{$suffix}", $bare], true)) {
                return true;
            }
        }

        return $this->home()->matchesStem && in_array($short, [$stem, $singular], true);
    }

    /**
     * Refuses a test that needs what only an application test case has, or whose text would change when indented.
     */
    private function assertMovable(Class_ $class): void
    {
        $methods = array_map(static fn (ClassMethod $method): string => $method->name->toString(), $class->getMethods());
        $properties = [];

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $declared) {
                $properties[] = $declared->name->toString();
            }
        }

        foreach ([
            'setUpBeforeClass',
            'tearDownAfterClass',
        ] as $hook) {
            if (in_array($hook, $methods, true)) {
                throw TestMoveRefused::needsTestCase("{$hook}()");
            }
        }

        if (array_intersect($properties, self::CASE_PROPERTIES) !== []) {
            throw TestMoveRefused::needsTestCase('a property the validator test case declares');
        }

        $local = Option::fromValue($class->namespacedName?->toString());

        foreach (TreeFile::findIn($class, static fn (Node $node): bool => true) as $node) {
            self::assertAvailable($node, $methods, $properties);
            $this->assertNoNeighbour($node, $local);
        }
    }

    /**
     * Refuses a name of another class of the tests' own namespace, which the validator's namespace would not find.
     *
     * @param  Node  $node
     * @param  Option<string>  $local  the test class's own name; none for a class without one
     * @return void
     */
    private function assertNoNeighbour(Node $node, Option $local = new None()): void
    {
        if (! $node instanceof Name) {
            return;
        }

        foreach (Option::fromValue($node->getAttribute('resolvedName')?->toString()) as $resolved) {
            $isLocal = $local->select($resolved)->isDefined();
            $isNeighbour = ! $isLocal && ClassNameText::namespaceOf($resolved) === $this->home()->testsNamespace;

            if ($isNeighbour) {
                throw TestMoveRefused::needsTestCase($resolved);
            }
        }
    }

    /**
     * @param  Node  $node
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

        $isHook = in_array($member, ['setUp', 'tearDown'], true);

        if ($isOnClass && $node->class->toLowerString() === 'parent' && ! $isHook) {
            $called = [
                'parent::',
                ...Option::fromValue($member),
            ];

            throw TestMoveRefused::needsTestCase(implode($called));
        }

        if ($node instanceof PropertyFetch && $isOnItself && ! in_array($member, [
            ...$properties,
            ...self::CASE_PROPERTIES,
        ], true)) {
            throw TestMoveRefused::needsTestCase("\$this->{$member}");
        }

        $isCall = ($node instanceof MethodCall && $isOnItself) || ($isOnClass && ! $isHook);

        if ($isCall && $member !== null && ! self::isAvailableMethod($member, $methods)) {
            throw TestMoveRefused::needsTestCase("{$member}()");
        }
    }

    /**
     * @param  string  $method
     * @param  list<string>  $methods
     * @return bool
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
    private function testsMethodOf(CodebaseTree $tree, TreeFile $test, string $targetPath): string
    {
        $class = self::classIn($test);
        $code = $tree->codeOf($test->path);
        $kept = $code->flatMap(self::membersOf($class, ?))->map(self::withFolderKept(?, $test->path, $targetPath));
        $members = $kept->map(self::indented(?, 8));
        $comment = self::commentOf($class);

        $home = $this->home();
        $testCase = ClassNameText::shortName($home->testCase);
        $modifiers = $home->isStatic ? 'public static' : 'public';
        $made = $home->isStatic ? 'new class' : 'new class($this)';

        $pieces = [
            $comment,
            "    {$modifiers} function tests(): {$testCase}\n",
            "    {\n",
            "        return {$made} extends {$testCase}\n",
            "        {\n",
            ...$members,
            "        };\n",
            "    }\n",
        ];

        return implode($pieces);
    }

    /**
     * The moved text with each __DIR__ still naming the test's old folder, from the folder it moves to.
     */
    private static function withFolderKept(string $text, string $testPath, string $targetPath): string
    {
        if (dirname($targetPath) === dirname($testPath)) {
            return $text;
        }

        $from = explode('/', trim(dirname($targetPath), '/'));
        $to = explode('/', trim(dirname($testPath), '/'));
        $shared = 0;

        while ($shared < min(count($from), count($to)) && $from[$shared] === $to[$shared]) {
            $shared++;
        }

        $up = array_fill(0, count($from) - $shared, '..');
        $relative = implode('/', [...$up, ...array_slice($to, $shared)]);

        return str_replace('__DIR__', "__DIR__.'/{$relative}'", $text);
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
     * The method's whole lines; none for no method.
     *
     * @param  string  $code
     * @param  ClassMethod|null  $method
     * @return Option<string>
     */
    private static function textOf(string $code, ClassMethod|null $method = null): Option
    {
        return Option::fromValue($method)->map(self::linesOfMethod($code, ?));
    }

    /**
     * The method's whole lines.
     */
    private static function linesOfMethod(string $code, ClassMethod $method): string
    {
        return self::linesOf($code, $method, $method);
    }

    /**
     * @param  string  $text
     * @param  int  $spaces
     * @return string
     */
    private static function indented(string $text, int $spaces): string
    {
        $lines = explode("\n", $text);
        $indent = str_repeat(' ', $spaces);
        $indented = [];

        foreach ($lines as $line) {
            $indented[] = Option::fromText($line)->isDefined() ? $indent.$line : $line;
        }

        return implode("\n", $indented);
    }

    /**
     * The text under its divider; a divider the method's own comments carried from its last place is dropped, and
     * none is left for a text of nothing but dividers.
     *
     * @param  string  $divider
     * @param  string  $text
     * @return Option<string>
     */
    private static function section(string $divider, string $text): Option
    {
        $lines = explode("\n", $text);

        $kept = array_filter($lines, static fn (string $line): bool => ! in_array($line, [
            self::FIXTURES_DIVIDER,
            self::TESTS_DIVIDER,
        ], true));

        $method = ltrim(implode("\n", $kept), "\n");

        return Option::fromText($method)->map(self::underDivider($divider, ?));
    }

    /**
     * The method under the divider, with a blank line between them.
     */
    private static function underDivider(string $divider, string $method): string
    {
        return "\n{$divider}\n\n{$method}";
    }

    /**
     * The code split around the class body with the members cut out of it and the dividers gone: the code before the
     * body's first member, the body, and the closing brace with what follows.
     *
     * @param  string  $code
     * @param  list<ClassMethod>  $members
     * @param  Class_  $class
     * @param  list<string>  $dividers
     * @return array{before: string, body: string, after: string}
     */
    private static function withoutMembers(string $code, array $members, Class_ $class, array $dividers): array
    {
        $open = strpos($code, '{', $class->name?->getEndFilePos() ?? $class->getStartFilePos());
        $close = $class->getEndFilePos();
        $body = substr($code, $open + 1, $close - $open - 1);

        foreach ($members as $member) {
            $body = Str::remove(self::linesOf($code, $member, $member), $body);
        }

        foreach ($dividers as $divider) {
            $body = Str::remove("{$divider}\n", $body);
        }

        while (str_contains($body, "\n\n\n")) {
            $body = str_replace("\n\n\n", "\n\n", $body);
        }

        return [
            'before' => substr($code, 0, $open + 1),
            'body' => $body,
            'after' => substr($code, $close),
        ];
    }

    /**
     * The imports the moved test needs in the validator's file: each the members use and the file lacks.
     *
     * @param  TreeFile  $validator
     * @param  TreeFile  $test
     * @param  string  $validatorName
     * @return list<string> import lines
     */
    private function importsFor(TreeFile $validator, TreeFile $test, string $validatorName): array
    {
        $members = self::membersOf(self::classIn($test), $test->committedCode());
        $known = $validator->imports();
        $lines = ['use '.$this->home()->testCase.';'];

        foreach ($test->nodesOf(Use_::class) as $import) {
            foreach ($import->uses as $use) {
                $class = $use->name->toString();
                $short = $use->getAlias()->toString();
                $isFunction = $import->type === Use_::TYPE_FUNCTION;

                $isMentioned = $members->map(self::mentions(?, $short))->getOrElse(false);

                if (in_array($class, $this->home()->bases, true) || $short === $validatorName || ! $isMentioned) {
                    continue;
                }

                $already = $known[strtolower($short)] ?? null;

                if ($already !== null && $already !== $class) {
                    throw TestMoveRefused::importClash($short, $class);
                }

                if ($already === null) {
                    $lines[] = self::importLineOf($class, $short, $isFunction);
                }
            }
        }

        return array_values(array_unique($lines));
    }

    /**
     * The import line of the class under its short name, as a function import when it is one.
     */
    private static function importLineOf(string $class, string $short, bool $isFunction): string
    {
        $pieces = [
            $isFunction ? 'use function ' : 'use ',
            $class,
        ];

        if ($short !== ClassNameText::shortName($class)) {
            $pieces[] = " as {$short}";
        }

        $pieces[] = ';';

        return implode($pieces);
    }

    /**
     * The whole lines of the class's members, from the first one's comment to the last one's end; none for a class
     * without members.
     *
     * @param  Class_  $class
     * @param  string  $code
     * @return Option<string>
     */
    private static function membersOf(Class_ $class, string $code): Option
    {
        $first = $class->stmts[0] ?? null;
        $last = $class->stmts[count($class->stmts) - 1] ?? null;

        if ($first === null || $last === null) {
            return new None();
        }

        return new Some(self::linesOf($code, $first, $last));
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

            if (! self::isNameSegment($before) && $before !== '\\' && ! self::isNameSegment($after)) {
                return true;
            }

            $at = strpos($text, $word, $at + 1);
        }

        return false;
    }

    /**
     * @param  string  $character
     * @return bool
     */
    private static function isNameSegment(string $character): bool
    {
        return ctype_alnum($character) || $character === '_' || $character === '$';
    }

    /**
     * The code before the class body with the imports added after its last import.
     *
     * @param  string  $before
     * @param  list<string>  $imports
     * @return string
     */
    private static function withImports(string $before, array $imports): string
    {
        $missing = array_values(array_filter($imports, static fn (string $line): bool => ! str_contains($before, "\n{$line}\n")));

        if ($missing === []) {
            return $before;
        }

        $at = self::importPlaceOf($before);

        return substr($before, 0, $at).implode("\n", $missing)."\n".substr($before, $at);
    }

    /**
     * Where a new import goes in the code before the class body: after its last import, else after the statement that
     * names its namespace, or its first statement when it has no namespace.
     *
     * @param  string  $before
     * @return int
     */
    private static function importPlaceOf(string $before): int
    {
        $lastImport = strrpos($before, "\nuse ");

        if ($lastImport !== false) {
            return strpos($before, "\n", $lastImport + 1) + 1;
        }

        $namespace = strpos($before, 'namespace ');

        if ($namespace === false) {
            return strpos($before, ";\n") + 2;
        }

        return strpos($before, ";\n", $namespace) + 2;
    }
}
