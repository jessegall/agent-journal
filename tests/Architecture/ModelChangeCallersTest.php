<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ModelChangeCallerValidator;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Only a command handler and the models change rows: no other class calls a model's change, the generated API's
 * create and delete methods or Eloquent's own writes. Any other code dispatches the command that makes the change.
 */
#[TimeLimit(seconds: 15, reason: 'It reads the call graph of every PHP file of app and the domains.')]
final class ModelChangeCallersTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/CompositeSteps';

    public function test_a_change_called_outside_a_handler_is_found_and_one_in_a_handler_is_not(): void
    {
        $validator = new ModelChangeCallerValidator();
        $facts = ArchitectureTester::findingsByFile($validator, [base_path(self::FIXTURES)]);

        $this->assertSame([
            'Tests\\Fixtures\\CompositeSteps\\Commands\\OrderPacker::discard calls Model::delete',
            'Tests\\Fixtures\\CompositeSteps\\Commands\\OrderPacker::repack calls Order::unpack',
        ], $validator->validate($facts));
    }

    public function test_only_handlers_and_models_change_records(): void
    {
        $findings = ArchitectureTester::findingsOf(ModelChangeCallerValidator::class);

        $message = ArchitectureTester::messageOf(ModelChangeCallerValidator::class);

        $this->assertNoResults($findings, $message."\n".implode("\n", $findings));
    }
}
