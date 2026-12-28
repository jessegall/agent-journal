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
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\Models\ToolCard;
use App\Engine\States\ToolCardReader;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Tests\Support\DrivesProfiledAgent;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CardResponse;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolCardReader::class)]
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

    public function test_the_card_says_what_the_profile_says_before_the_agent_asks(): void
    {
        $this->limitTo(['tools' => ['read']]);
        $runId = $this->openRun();

        $this->receive($runId, 'Read', ToolType::Read);

        $card = ToolCard::query()->forActor($this->agent)->sole();
        $response = CardResponse::of($card->card, $this->callOf('Edit', ToolType::Write))->get();

        $this->assertTrue($card->holdsFor($runId));
        $this->assertSame(HookDecision::Deny, $response->decision);
        $this->assertStringContainsString(ToolType::Write->label(), $response->reason->get());

        $this->receive($runId, 'Edit', ToolType::Write);
    }

    public function test_a_changed_profile_stands_on_the_card_at_once(): void
    {
        $profileId = $this->limitTo(['tools' => ['read']]);
        $runId = $this->openRun();

        $this->receive($runId, 'Read', ToolType::Read);

        $data = UpdateProfileData::new(access: ProfileAccessData::from(['tools' => ['read', 'write']]));

        $this->dispatch(new UpdateProfileCommand($profileId, $data));

        $card = ToolCard::query()->forActor($this->agent)->sole();
        $response = CardResponse::of($card->card, $this->callOf('Edit', ToolType::Write))->get();

        $this->assertTrue($card->holdsFor($runId));
        $this->assertSame(HookDecision::Neutral, $response->decision);
    }

    public function test_an_agent_without_a_run_has_no_card(): void
    {
        $this->dispatch(new PushRootStatesCommand($this->agent->actorId()));

        $this->assertSame(0, ToolCard::query()->count());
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
}
