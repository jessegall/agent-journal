<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Where a kind of class keeps its own tests, and where its old test classes come from: the rules of the architecture
 * tester, or the registered refactor tools.
 */
final readonly class TestHome
{
    /**
     * @param  string  $testsFolder
     * @param  string  $testsNamespace
     * @param  list<string>  $bases  the classes an old test may extend
     * @param  list<string>  $targetNamespaces  the namespaces of the classes tests move into
     * @param  list<string>  $targetFolders  the folders of those classes, from the project
     * @param  string  $registry
     * @param  list<string>  $registryLists  the constant lists of the registry that name those classes
     * @param  string  $testCase
     * @param  bool  $isStatic
     * @param  list<string>  $targetSuffixes  the endings a class's name has beyond what its test is named for
     * @param  bool  $matchesStem  whether a class named just as its test, without an ending, is one too
     * @param  string  $bodyDivider
     * @param  string  $ownerBase
     * @param  Option<string>  $judgedList  the registry list of the classes it judges; none when it judges none
     */
    public function __construct(
        public string $testsFolder,
        public string $testsNamespace,
        public array $bases,
        public array $targetNamespaces,
        public array $targetFolders,
        public string $registry,
        public array $registryLists,
        public string $testCase,
        public bool $isStatic,
        public array $targetSuffixes,
        public bool $matchesStem,
        public string $bodyDivider,
        public string $ownerBase,
        public Option $judgedList = new None(),
    ) {}

    /**
     * The architecture rules: validators and rule scans, their old tests in tests/Machinery/Architecture.
     */
    public static function rules(): self
    {
        return new self(
            'tests/Machinery/Architecture',
            'Tests\\Machinery\\Architecture',
            [
                'Tests\\Architecture\\TestCase',
            ],
            [
                'Tests\\Architecture\\Validators',
                'Tests\\Architecture\\Support',
            ],
            [
                'tests/Architecture/Validators',
                'tests/Architecture/Support',
            ],
            'tests/Architecture/Engine/CodeValidatorRegistry.php',
            [
                'VALIDATORS',
                'FACT_SCANS',
            ],
            'Tests\Architecture\Engine\CodeValidatorTestCase',
            false,
            [
                'Validator',
                'Scan',
            ],
            false,
            '    // ----------[ Rule ]----------',
            'Tests\Architecture\Engine\CodeValidator',
            new Some('VALIDATORS'),
        );
    }

    /**
     * The registered refactor tools, their old tests in tests/Unit/Tools.
     */
    public static function tools(): self
    {
        return new self(
            'tests/Unit/Tools',
            'Tests\\Unit\\Tools',
            [
                'PHPUnit\\Framework\\TestCase',
            ],
            [
                'Tools\\Refactoring\\PHP\\Tools',
            ],
            [
                'tools/refactoring/PHP/Tools',
            ],
            'tools/refactoring/PHP/Support/RefactorTools.php',
            [
                'ALL',
            ],
            'Tests\\Architecture\\Engine\\RefactorToolTestCase',
            true,
            [
                'Tool',
            ],
            true,
            '    // ----------[ Steps ]----------',
            'Tools\\Refactoring\\PHP\\Support\\RefactorTool',
        );
    }
}
