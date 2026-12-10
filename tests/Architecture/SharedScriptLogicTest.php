<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ScriptShapeValidator;
use Tests\Support\TimeLimits\TimeLimit;

final class SharedScriptLogicTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/SharedScriptLogic';

    #[TimeLimit(seconds: 15, reason: 'It reads the executable blocks in frontend files that have changed.')]
    public function test_frontend_scripts_do_not_repeat_logic(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(ScriptShapeValidator::class));
    }

    public function test_matching_statement_shapes_are_found_after_identifiers_change(): void
    {
        $facts = ArchitectureTester::findingsByFile(ScriptShapeValidator::class, [base_path(self::FIXTURE)]);

        $this->assertSame(
            [[self::FIXTURE.'/FirstPanel.vue:3', self::FIXTURE.'/SecondPanel.vue:3']],
            (new ScriptShapeValidator())->validate($facts),
        );
    }
}
