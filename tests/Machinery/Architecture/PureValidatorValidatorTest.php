<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\PureValidatorValidator;
use Tests\Architecture\TestCase;

/**
 * The rule that keeps every architecture validator pure finds each way around the parsed file, an imported alias, a
 * dynamic call, call_user_func and a tree walk of its own included, and passes a validator that searches through
 * NodeIndex and reads only the parsed file's facts.
 */
final class PureValidatorValidatorTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/PureValidators';

    public function test_every_way_around_the_parsed_file_is_found_and_a_pure_validator_passes(): void
    {
        $impure = ArchitectureTester::findings(PureValidatorValidator::class, [base_path(self::FIXTURES.'/ImpureValidator.php')]);
        $pure = ArchitectureTester::findings(PureValidatorValidator::class, [base_path(self::FIXTURES.'/PureValidator.php')]);

        $actual = array_map(self::faultOf(...), $impure);
        $this->assertSame([
            'preg_match()',
            'preg_match()',
            'file_get_contents()',
            'App\\Support\\Reflection\\Reflector::',
            'new ReflectionClass',
            'new Symfony\\Component\\Process\\Process',
            'Tests\\Support\\ScanCache\\ParsedFile::',
            'a dynamic function call',
            'call_user_func()',
            'new PhpParser\\NodeFinder',
            'new PhpParser\\NodeTraverser',
        ], $actual);
        $this->assertSame([], $pure);
    }

    public function test_a_refactor_tool_that_goes_round_the_shared_tree_is_found_and_a_pure_one_passes(): void
    {
        $impure = ArchitectureTester::findings(PureValidatorValidator::class, [base_path(self::FIXTURES.'/ImpureRefactorTool.php')]);
        $pure = ArchitectureTester::findings(PureValidatorValidator::class, [base_path(self::FIXTURES.'/PureRefactorTool.php')]);

        $actual = array_map(self::faultOf(...), $impure);
        $this->assertSame(['file_get_contents()', 'file_put_contents()', 'new PhpParser\\ParserFactory'], $actual);
        $this->assertSame([], $pure);
    }

    private static function faultOf(string $finding): string
    {
        return explode(' ', $finding, 2)[1];
    }
}
