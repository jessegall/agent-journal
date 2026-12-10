<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands;

use App\Access\AccessConfiguration;
use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\CommandAdmissionRefused;
use App\Http\Events\LiveValueInvalidated;
use Domain\Rules\Commands\RemoveRule\RemoveRuleCommand;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Events\RuleRemoved;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Models\Rule;
use Domain\Rules\Tests\Fixtures\RuleFixtureBuilder;
use Domain\Rules\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * The user removes a rule that holds, and it stops holding; an agent may not remove one, and a rule that is not there
 * is refused by name.
 */
#[TestsCommand(RemoveRuleCommand::class)]
final class RemoveRuleTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'rules',
        'users',
    ];

    private Rule $active;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([RuleRemoved::class]);
        $this->journal->agent('Planner')->owner();

        $this->active = $this->journal->fixtures(RuleFixtureBuilder::class)
            ->holdingRule('Held', 'Held rule.', proposer: 'Planner')
            ->ruleCalled('Held');
    }

    public function test_a_removed_rule_no_longer_holds_and_says_so(): void
    {
        $this->journal->run(new RemoveRuleCommand($this->active->id));

        $this->assertSame(RuleStatus::Removed, $this->active->refresh()->status);
        Event::assertDispatched(RuleRemoved::class, fn (RuleRemoved $event) => $event->ruleId === $this->active->id);
    }

    public function test_an_agent_can_not_remove_a_rule_and_it_still_holds(): void
    {
        $this->journal->actAs('Planner');

        $this->assertThrows(
            fn () => $this->journal->run(new RemoveRuleCommand($this->active->id)),
            CommandAdmissionRefused::class,
        );

        $this->assertSame(RuleStatus::Active, $this->active->refresh()->status);
    }

    public function test_a_rule_that_is_not_there_is_refused_by_name(): void
    {
        $missingId = strtolower((string) Str::ulid());

        $expectedMessage = RuleMissing::withId($missingId)->getMessage();
        $this->assertThrows(
            fn () => $this->journal->run(new RemoveRuleCommand($missingId)),
            RuleMissing::class,
            $expectedMessage,
        );
    }

    public function test_a_removed_rule_changes_the_page_too(): void
    {
        Event::fake([LiveValueInvalidated::class]);

        $this->app->make(CommandBus::class)->run(
            new RemoveRuleCommand($this->oldRule()->id),
        );

        Event::assertDispatchedTimes(LiveValueInvalidated::class, 1);
    }

    public function test_with_no_owner_nobody_is_notified(): void
    {
        Event::fake([LiveValueInvalidated::class]);

        $this->app->instance(AccessConfiguration::class, new AccessConfiguration());

        $this->app->make(CommandBus::class)->run(
            new RemoveRuleCommand($this->oldRule()->id),
        );

        Event::assertNotDispatched(LiveValueInvalidated::class);
    }

    private function oldRule(): Rule
    {
        return $this->journal->user('Proposer')->user('Approver')->fixtures(RuleFixtureBuilder::class)
            ->holdingRule('Old rule', 'Old rule.', 'Proposer', 'Approver')
            ->ruleCalled('Old rule');
    }
}
