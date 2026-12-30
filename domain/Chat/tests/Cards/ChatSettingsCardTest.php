<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Cards;

use App\Drivers\Claude\RelayDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Chat\Http\Cards\ChatSettingsCard;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatSettingsCard::class)]
final class ChatSettingsCardTest extends EngineTestCase
{
    use SeedsAssignments;

    #[WritesRecords('an agent on a machine, which only a terminal there starts')]
    public function test_a_local_child_reads_outside_but_writes_only_in_its_folder(): void
    {
        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Agent'));
        $child = $this->childOf($agent);

        $onMachine = [
            'driver' => RelayDriver::class,
            'model' => 'haiku',
        ];

        Agent::query()->findOrFail($child->id)->forceFill($onMachine)->saveQuietly();

        $chatId = $this->chatOf($user, $agent);

        $this->assertTrue($this->isLineAllowed($child, 'cat /Users/ada/other/README.md'));
        $this->assertFalse($this->isLineAllowed($child, 'rm /Users/ada/other/README.md'));
        $this->assertFalse($this->isLineAllowed($child, 'cat /Users/ada/.ssh/config'));

        $this->post("/chats/{$chatId}/settings", ['letsReadOutside' => false]);

        $this->assertFalse($this->isLineAllowed($child, 'cat /Users/ada/other/README.md'));
    }

    /**
     * Whether the agent may run the line from its own folder.
     */
    private function isLineAllowed(Actor $agent, string $line): bool
    {
        $call = new HookCall(
            'PreToolUse',
            ['cwd' => '/Users/ada/project'],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some(ShellCall::requested((string) Str::ulid(), $line)),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call))->decision->isNot(HookDecision::Deny);
    }

    /**
     * A chat of the user and the agents, by its id.
     */
    private function chatOf(Actor $user, Actor ...$agents): string
    {
        return $this->openInbox('Talk', [$user, ...$agents])->id;
    }
}
