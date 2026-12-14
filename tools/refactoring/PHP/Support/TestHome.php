<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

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
     * @param  string  $judgedList
     * @param  string  $bodyDivider
     * @param  string  $ownerBase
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
        public string $judgedList,
        public string $bodyDivider,
        public string $ownerBase,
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
            'VALIDATORS',
            '    // ----------[ Rule ]----------',
            'Tests\Architecture\Engine\CodeValidator',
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
                '',
            ],
            '',
            '    // ----------[ Steps ]----------',
            'Tools\\Refactoring\\PHP\\Support\\RefactorTool',
        );
    }
}
