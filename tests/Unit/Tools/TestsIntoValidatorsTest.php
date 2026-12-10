<?php

declare(strict_types=1);

namespace Tests\Unit\Tools;

use Illuminate\Container\Container;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PHPUnit\Framework\TestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Tools\TestsIntoValidators;

/**
 * The tests-into-validators tool on one shared tree of fixture tests: a test that asserts the project keeps a rule
 * registers the rule, a test that asserts what a rule finds on fixtures becomes a fixture case, a tool proof hangs on
 * that case, a class with no test left is deleted, and a test the tool cannot read stays. Nothing is written.
 */
final class TestsIntoValidatorsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/TestsIntoValidators';

    private const string ROOT_NAMESPACE = 'Tests\\Fixtures\\TestsIntoValidators';

    /**
     * @var array<string, string>
     */
    private array $codes = [];

    private CodebaseTree $tree;

    protected function setUp(): void
    {
        $root = (string) realpath(__DIR__.'/../../..');
        $folder = $root.'/'.self::FIXTURES;
        $files = [];

        foreach (['Engine', 'Validators', 'Tests'] as $subfolder) {
            array_push($files, ...glob("{$folder}/{$subfolder}/*.php") ?: []);
        }

        $this->tree = new CodebaseTree($files, $root);
        $tool = new TestsIntoValidators(
            self::ROOT_NAMESPACE.'\\Engine\\SampleTester',
            self::FIXTURES.'/Tests',
            self::ROOT_NAMESPACE.'\\Tests',
        );

        $tool->run($this->tree, new Committer(false), new Container());

        foreach ($this->tree->touchedFiles() as $file) {
            $this->codes[basename($file->path)] = $file->isDeleted() ? '' : $file->committedCode();
        }
    }

    public function test_a_rule_the_project_must_keep_moves_from_the_fact_scans_to_the_validators(): void
    {
        $this->assertSame(
            ['SilentValidator', 'LineLengthValidator', 'ShoutValidator'],
            self::classesListedIn($this->codes['SampleTester.php'], 'VALIDATORS'),
        );
        $this->assertSame([], self::classesListedIn($this->codes['SampleTester.php'], 'FACT_SCANS'));
    }

    public function test_a_test_that_judges_fixtures_becomes_a_fixture_case_with_its_tool_proof(): void
    {
        $code = $this->codes['LineLengthValidator.php'];

        $this->assertSame(['key', 'collect', 'message', 'fixtureCases', 'fixingTool'], self::methodsIn($code));
        $this->assertSame(1, self::occurrencesOf($code, New_::class, 'FixtureCase'));
        $this->assertSame(1, self::occurrencesOf($code, New_::class, 'TrailingNulls'));
    }

    public function test_a_class_with_no_test_left_is_deleted_and_a_test_it_cannot_read_stays(): void
    {
        $deleted = array_filter(
            $this->tree->touchedFiles(),
            static fn ($file) => basename($file->path) === 'ShoutTest.php' && $file->isDeleted(),
        );

        $this->assertCount(1, $deleted);
        $left = self::methodsIn($this->codes['LineLengthTest.php']);

        $this->assertSame(['test_the_fixture_has_a_file', 'unusedHelper'], $left);
    }

    /**
     * @return list<string>
     */
    private static function methodsIn(string $code): array
    {
        $statements = new ParserFactory()->createForNewestSupportedVersion()->parse($code) ?? [];
        $methods = new NodeFinder()->findInstanceOf($statements, ClassMethod::class);

        return array_map(static fn (ClassMethod $method) => $method->name->toString(), $methods);
    }

    /**
     * @return list<string>
     */
    private static function classesListedIn(string $code, string $constant): array
    {
        $statements = new ParserFactory()->createForNewestSupportedVersion()->parse($code) ?? [];
        $listed = [];

        foreach (new NodeFinder()->findInstanceOf($statements, ClassConst::class) as $statement) {
            foreach ($statement->consts as $declared) {
                $listed = $declared->name->toString() === $constant ? self::namesOf($declared->value) : $listed;
            }
        }

        return $listed;
    }

    /**
     * @return list<string>
     */
    private static function namesOf(object $list): array
    {
        $fetches = new NodeFinder()->findInstanceOf([$list], ClassConstFetch::class);

        $names = array_map(static fn (ClassConstFetch $fetch) => $fetch->class, $fetches);

        return array_map(static fn (mixed $name) => $name instanceof Name ? $name->getLast() : '', $names);
    }

    /**
     * How many nodes of the type the code holds that build the named class.
     *
     * @param  class-string  $type
     */
    private static function occurrencesOf(string $code, string $type, string $name): int
    {
        $statements = new ParserFactory()->createForNewestSupportedVersion()->parse($code) ?? [];
        $nodes = new NodeFinder()->findInstanceOf($statements, $type);
        $named = array_filter($nodes, static fn (object $node) => self::nameOf($node) === $name);

        return count($named);
    }

    private static function nameOf(object $node): string
    {
        return $node instanceof New_ && $node->class instanceof Name ? $node->class->getLast() : '';
    }
}
