<?php

declare(strict_types=1);

namespace Tests\Integrations;

use App\Drivers\Claude;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateTypeRegistry;
use Domain\Integrations\Data\BeforeIntegrationConditionData;
use Domain\Integrations\Triggers\IntegrationAccountChoices;
use Domain\Integrations\Triggers\IntegrationActionChoices;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Events\IntegrationAccountDeleted;
use Domain\Integrations\Events\IntegrationAccountRenewed;
use Domain\Integrations\Events\IntegrationAccountUpdated;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Tests\Support\SeedsServices;
use Domain\Integrations\Triggers\BeforeIntegration;
use Domain\Skills\Commands\ReadSkills\ReadSkillsCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Guards\SkillGuardReader;
use Domain\Skills\Models\Skill;
use Domain\Skills\SkillsDomain;
use Domain\Skills\Words\SkillTriggerIndex;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(BeforeIntegration::class)]
#[RequiresOptionalDomain(SkillsDomain::class)]
#[RequiresOptionalDomain(IntegrationsDomain::class)]
final class BeforeIntegrationTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsServices;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
    }

    public function test_every_action_or_one_of_the_chosen_account_waits_for_its_skill(): void
    {
        $user = $this->actor();
        $account = $this->weatherAccount($user);
        $other = $this->weatherAccount($user);
        $agent = $this->agentActor();

        $this->workForOwnerOf($account, $agent);

        $every = $this->guarding('every', ['account' => $account->id]);

        $one = $this->guarding('one', [
            'account' => $other->id,
            'action' => 'createAlert',
        ]);

        $this->beginSession($agent);

        $this->assertSame(HookDecision::Deny, $this->calls($agent, $this->nameOf($account, 'forecast'))->decision);
        $this->assertSame(HookDecision::Deny, $this->calls($agent, $this->nameOf($other, 'createAlert'))->decision);
        $this->assertNotSame(HookDecision::Deny, $this->calls($agent, $this->nameOf($other, 'forecast'))->decision);

        $readings = $this->asActor($agent, fn () => $this->dispatch(new ReadSkillsCommand([$every, $one])));

        $this->assertStringContainsString('Weather', $readings[0]->reason->get());
        $this->assertStringStartsWith('Before', $readings[0]->reason->get());

        $this->assertNotSame(HookDecision::Deny, $this->calls($agent, $this->nameOf($account, 'forecast'))->decision);
        $this->assertNotSame(HookDecision::Deny, $this->calls($agent, $this->nameOf($other, 'createAlert'))->decision);
    }

    public function test_a_deleted_account_holds_nothing_and_its_row_says_it_is_unavailable(): void
    {
        $user = $this->actor();
        $account = $this->weatherAccount($user);
        $agent = $this->agentActor();
        $skillId = $this->guarding('every', ['account' => $account->id]);

        $this->assertTrue($this->app->make(StateTypeRegistry::class)->makesCardsStale(IntegrationAccountDeleted::class));
        $this->assertNotSame([], $this->guardRules($agent));

        $this->asActor($user, fn () => $this->dispatch(new DeleteIntegrationAccountCommand($account->id)));

        $this->app->forgetScopedInstances();

        $this->beginSession($agent);

        $this->assertSame([], $this->guardRules($agent));
        $this->assertNotSame(HookDecision::Deny, $this->calls($agent, "{$account->id}/1/forecast")->decision);

        $this->actingAs($user);

        $this->get(route('skills.details', $skillId))->assertInertia(
            static fn (AssertableInertia $page) => $page->where('triggers.rows.0.isAvailable', false),
        );
    }

    public function test_a_renewed_sign_in_leaves_the_cards_as_they_are(): void
    {
        $types = $this->app->make(StateTypeRegistry::class);

        $this->assertFalse($types->makesCardsStale(IntegrationAccountRenewed::class));
        $this->assertTrue($types->makesCardsStale(IntegrationAccountUpdated::class));
    }

    public function test_a_user_chooses_only_an_account_they_may_see(): void
    {
        $owner = $this->actor();
        $account = $this->weatherAccount($owner);
        $skillId = $this->guarding('mine', ['account' => $account->id]);
        $stranger = $this->actor();

        $this->expectException(ValidationException::class);

        $this->asActor($stranger, fn () => $this->dispatch(new UpdateSkillCommand($skillId, UpdateSkillData::new(
            triggers: [[
                'key' => 'integration.before',
                'account' => $account->id,
                'action' => 'createAlert',
            ]],
            triggerVersion: 1,
        ))));
    }

    public function test_three_hundred_skills_on_one_account_ask_the_database_no_more_than_one(): void
    {
        $user = $this->actor();
        $account = $this->weatherAccount($user);
        $agent = $this->agentActor();

        $this->guarding('first', ['account' => $account->id]);

        $one = $this->queriesOn('integration_accounts', fn () => $this->guardRules($agent));

        $this->copySkill(299);

        $this->app->forgetScopedInstances();

        $many = $this->queriesOn('integration_accounts', fn () => $this->guardRules($agent));

        $this->assertNotSame([], $one);
        $this->assertCount(count($one), $many);
    }

    public function test_both_fields_and_every_saved_condition_share_one_read_of_the_accounts(): void
    {
        $user = $this->actor();
        $accounts = [$this->weatherAccount($user), $this->weatherAccount($user), $this->weatherAccount($user)];
        $stranger = $this->actor();

        $this->app->forgetScopedInstances();

        $queries = $this->queriesOn('integration_accounts', function () use ($user, $accounts): void {
            $this->asActor($user, function () use ($user, $accounts): void {
                $this->assertCount(3, $this->app->make(IntegrationAccountChoices::class)->choices());
                $this->app->make(IntegrationActionChoices::class)->choices();

                foreach ($accounts as $account) {
                    $condition = BeforeIntegrationConditionData::from(['account' => $account->id]);
                    $trigger = $this->app->make(BeforeIntegration::class);

                    $this->assertTrue($trigger->isChoosableBy($user, $condition));
                    $this->assertTrue($trigger->targetOf($condition)->isDefined());
                }
            });
        });

        $this->assertCount(1, $queries);

        $this->assertFalse($this->app->make(BeforeIntegration::class)->isChoosableBy(
            $stranger,
            BeforeIntegrationConditionData::from(['account' => $accounts[0]->id]),
        ));
    }

    /**
     * Adds that many copies of the one skill there is.
     */
    #[WritesRecords('three hundred skills, which take longer to write by command than a test has')]
    private function copySkill(int $times): void
    {
        $row = Skill::query()->sole()->getAttributes();

        $copies = array_map(static fn (int $number): array => [
            ...$row,
            'id' => strtolower((string) Str::ulid()),
            'number' => $row['number'] + $number,
            'name' => "more-{$number}",
            'folder_name' => "more-{$number}",
            'shipped_key' => "more-{$number}",
        ], range(1, $times));

        Skill::query()->insert($copies);

        $this->app->make(SkillTriggerIndex::class)->forget();
    }

    /**
     * The tool rules of the first skill the agent has not read.
     *
     * @param  Actor  $agent
     * @return list<object>
     */
    private function guardRules(Actor $agent): array
    {
        return $this->app->make(SkillGuardReader::class)->guardsFor($agent->actorId(), [], [])[0]->rules ?? [];
    }

    /**
     * The id of a shipped skill that is read before the integration of the row.
     *
     * @param  string  $key
     * @param  array<string, string>  $condition
     * @return string
     */
    private function guarding(string $key, array $condition): string
    {
        $data = CreateSkillData::new(name: $key, description: 'Read first.', body: '# Text');

        $rows = [[
            'key' => 'integration.before',
            ...$condition,
        ]];

        $this->dispatch(new WriteShippedSkillCommand(ShippedSkillData::new($key, $data, $rows)));

        return Skill::query()->shippedAs($key)->sole()->id;
    }

    /**
     * The answer to Claude calling the action.
     */
    private function calls(Actor $agent, string $action): HookResponse
    {
        $call = new Claude\HookProtocol()->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'mcp__journal__integration_actions_call',
            'tool_input' => ['action' => $action],
        ]);

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }

    /**
     * Starts a new session of the agent.
     */
    private function beginSession(Actor $agent): void
    {
        $call = new HookCall(
            HookType::SessionStarted->value,
            ['source' => 'startup'],
            ToolType::Other,
            shellCall: None::create(),
        );

        $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }
}
