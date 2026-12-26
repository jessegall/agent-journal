<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\Enums\ToolCardOutcome;
use App\Engine\States\Models\ToolCard;
use App\Engine\States\ToolCardCounter;
use App\Engine\States\ToolCardReader;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Tests\Support\DrivesProfiledAgent;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ToolCardReader::class)]
final class ToolCardReaderTest extends EngineTestCase
{
    use DrivesProfiledAgent;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->agent = $this->agentActor();
    }

    public function test_no_card_is_written_while_the_switch_is_off(): void
    {
        $this->receive($this->openRun(), 'Read', ToolType::Read);

        $this->assertSame(0, ToolCard::query()->count());
    }

    public function test_the_card_says_what_the_profile_says_before_the_agent_asks(): void
    {
        $this->limitTo(['tools' => ['read']]);

        $this->prepareResponses();

        $runId = $this->openRun();

        $this->receive($runId, 'Read', ToolType::Read);

        $card = ToolCard::query()->forActor($this->agent)->sole();
        $response = $card->card->responseTo($this->callOf('Edit', ToolType::Write))->get();

        $this->assertTrue($card->holdsFor($runId));
        $this->assertSame(HookDecision::Deny, $response->decision);
        $this->assertStringContainsString(ToolType::Write->label(), $response->reason->get());

        $this->receive($runId, 'Edit', ToolType::Write);

        $this->assertCounts(same: 1, different: 0, notReady: 1);
    }

    public function test_a_changed_profile_makes_the_card_stale_until_the_next_tool(): void
    {
        $profileId = $this->limitTo(['tools' => ['read']]);

        $this->prepareResponses();

        $runId = $this->openRun();

        $this->receive($runId, 'Read', ToolType::Read);

        $data = UpdateProfileData::new(access: ProfileAccessData::from(['tools' => ['read', 'write']]));

        $this->dispatch(new UpdateProfileCommand($profileId, $data));

        $this->assertFalse(ToolCard::query()->forActor($this->agent)->sole()->holdsFor($runId));

        $this->receive($runId, 'Edit', ToolType::Write);

        $this->assertTrue(ToolCard::query()->forActor($this->agent)->sole()->holdsFor($runId));
        $this->assertCounts(same: 0, different: 0, notReady: 2);
    }

    public function test_an_agent_without_a_run_has_no_card(): void
    {
        $this->prepareResponses();

        $this->dispatch(new PushRootStatesCommand($this->agent->actorId()));

        $this->assertSame(0, ToolCard::query()->count());
    }

    /**
     * Has the journal prepare answers for tools.
     */
    private function prepareResponses(): void
    {
        $this->dispatch(new UpdateSettingCommand(ToolCardReader::SETTING, true));
    }

    /**
     * The id of a run of the agent that is open.
     */
    private function openRun(): string
    {
        return $this->dispatch(new CreateDriverRunCommand(
            $this->agent->actorId(),
            'chat',
            DriverRun::hashOf('a-token'),
            StreamJsonDriver::class,
        ))->id;
    }

    /**
     * Gives the run a request for the tool.
     */
    private function receive(string $runId, string $tool, ToolType $type): void
    {
        $this->dispatch(new ReceiveHookCallCommand($runId, $this->callOf($tool, $type)));
    }

    /**
     * A request for the tool.
     */
    private function callOf(string $tool, ToolType $type): HookCall
    {
        return new HookCall('PreToolUse', [], $type, toolName: new Some($tool));
    }

    /**
     * Asserts how the cards did so far.
     */
    private function assertCounts(int $same, int $different, int $notReady): void
    {
        $counter = $this->app->make(ToolCardCounter::class);

        $this->assertSame($same, $counter->countOf(ToolCardOutcome::Same));
        $this->assertSame($different, $counter->countOf(ToolCardOutcome::Different));
        $this->assertSame($notReady, $counter->countOf(ToolCardOutcome::NotReady));
    }
}
