<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands;

use App\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\CommandAdmissionRefused;
use App\Http\Events\PageChanged;
use App\Http\UserChannel;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Exceptions\CrossProjectEdge;
use Domain\Rules\Commands\ApproveRule\ApproveRuleCommand;
use Domain\Rules\Commands\DenyRule\DenyRuleCommand;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Events\RuleApproved;
use Domain\Rules\Exceptions\RuleNotProposed;
use Domain\Rules\Http\Support\ActiveRuleReader;
use Domain\Rules\Models\Rule;
use Domain\Rules\Tests\Fixtures\RuleFixtureBuilder;
use Domain\Rules\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestId;
use Tests\Support\TestProjectFactory;
use Tests\Support\TestText;

/**
 * The user approves a proposed rule for its project or as Global, and it then holds; an agent may not approve one, a
 * rule already reviewed is refused and stays as it was, and a replacement must end with its replaced rule's owner.
 */
#[TestsCommand(ApproveRuleCommand::class)]
final class ApproveRuleTest extends TestCase
{
    use CommitsHookRecords;

    private const string TEXT = 'No phase waits on the user.';

    private const array TABLES = [
        'rules',
        'users',
    ];

    private Rule $proposed;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([RuleApproved::class]);
        $this->journal->agent('Planner')->owner();

        $this->proposed = $this->journal->fixtures(RuleFixtureBuilder::class)
            ->proposedRule('Proposed', self::TEXT, 'Planner', 'Agents keep forgetting it.')
            ->ruleCalled('Proposed');
    }

    public function test_an_approved_rule_holds_and_says_so(): void
    {
        $this->journal->run($this->approval($this->proposed, TestProjectFactory::localOwner()));

        $this->assertSame(RuleStatus::Active, $this->proposed->refresh()->status);

        $this->assertSame(
            [TestText::words(self::reminderOf($this->proposed))],
            array_map(TestText::words(...), $this->app->make(ActiveRuleReader::class)->reminders()),
        );

        Event::assertDispatched(
            RuleApproved::class,
            fn (RuleApproved $event) => $event->ruleId === $this->proposed->id,
        );
    }

    public function test_an_agent_can_not_approve_and_the_rule_stays_proposed(): void
    {
        $this->journal->actAs('Planner');

        $this->assertThrows(
            fn () => $this->journal->run($this->approval($this->proposed, TestProjectFactory::localOwner())),
            CommandAdmissionRefused::class,
        );

        $this->assertSame(RuleStatus::Proposed, $this->proposed->refresh()->status);
        Event::assertNotDispatched(RuleApproved::class);
    }

    public function test_a_rule_already_reviewed_is_refused_and_stays_as_it_was(): void
    {
        $this->journal->run(new DenyRuleCommand($this->proposed->id));

        $this->assertThrows(
            fn () => $this->journal->run($this->approval($this->proposed, TestProjectFactory::localOwner())),
            RuleNotProposed::class,
        );

        $this->assertSame(RuleStatus::Refused, $this->proposed->refresh()->status);
    }

    public function test_an_approved_rule_notifies_the_owner_once_on_their_private_channel(): void
    {
        Event::fake([PageChanged::class]);

        $rule = Rule::create(
            'Every phase ends with its tests.',
            'Agents keep forgetting it.',
            null,
            ActorReference::forUser(TestId::of(7)),
            TestProjectFactory::localOwner(),
        );

        $this->app->make(CommandBus::class)->run($this->approval($rule, TestProjectFactory::localOwner()));

        Event::assertDispatchedTimes(PageChanged::class, 1);

        Event::assertDispatched(PageChanged::class, fn (PageChanged $change) => $change->userIds === [
            $this->journal->ownerUser()->id,
        ]
            && $change->broadcastOn()[0]->name === 'private-'.UserChannel::nameFor($this->journal->ownerUser()->id)
            && $change->broadcastWith() === []);
    }

    public function test_the_owner_approves_an_agents_proposal_as_global(): void
    {
        $this->journal->project('Shop')->agent('Shopper', project: 'Shop');

        $proposal = $this->journal->fixtures(RuleFixtureBuilder::class)
            ->proposedRule('Shop rule', 'Ship on Fridays.', 'Shopper')
            ->ruleCalled('Shop rule');

        $this->journal->run($this->approval($proposal, ProjectOwner::global()));

        $approved = Rule::query()->findOrFail($proposal->id);

        $this->assertSame([RuleStatus::Active, null], [$approved->status, $approved->project_id]);
    }

    public function test_a_replacement_ending_with_another_owner_than_its_replaced_rule_is_refused(): void
    {
        $global = $this->journal->fixtures(RuleFixtureBuilder::class)
            ->proposedRule('Global', 'Every phase ends with its tests.', 'Planner')
            ->ruleCalled('Global');

        $global->approveBy($this->journal->actorCalled('Owner'), ProjectOwner::global());

        $replacement = Rule::create(
            'Every phase ends with its tests and its checks.',
            'The checks were forgotten.',
            $global->id,
            ActorReference::of($this->journal->agentCalled('Planner')),
            TestProjectFactory::localOwner(),
        );

        $this->assertThrows(
            fn () => $this->journal->run($this->approval($replacement, TestProjectFactory::localOwner())),
            CrossProjectEdge::class,
        );

        $this->assertSame(RuleStatus::Proposed, $replacement->refresh()->status);
    }

    /**
     * The reminder an agent is given of the rule while it holds.
     */
    private static function reminderOf(Rule $rule): AgentText
    {
        return AgentText::of('rules.reminder', ['number' => $rule->number, 'text' => $rule->text]);
    }

    private function approval(Rule $rule, ProjectOwner $owner): ApproveRuleCommand
    {
        return new ApproveRuleCommand($rule->id, $owner->key());
    }
}
