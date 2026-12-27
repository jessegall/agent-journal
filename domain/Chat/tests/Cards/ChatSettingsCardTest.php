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
use Domain\Core\Agents\Support\CopyLagPrompt;
use Domain\Core\Agents\Support\OutsideReach;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Str;
use Tests\Support\Attributes\PageTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[PageTest(ChatSettingsCard::class)]
final class ChatSettingsCardTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_user_lets_the_children_of_one_chat_read_outside_their_folder(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $outsider = $this->agentActor();
        $chatId = $this->chatOf($user, $agent);

        $this->chatOf($user, $outsider);

        $this->assertFalse($this->letsRead($agent, '/Users/ada/project/README.md'));

        $this->post("/chats/{$chatId}/settings", ['letsReadOutside' => true])->assertRedirect();

        $this->assertTrue($this->letsRead($agent, '/Users/ada/project/README.md'));
        $this->assertFalse($this->letsRead($outsider, '/Users/ada/project/README.md'));

        $this->post("/chats/{$chatId}/settings", ['letsReadOutside' => false]);

        $this->assertFalse($this->letsRead($agent, '/Users/ada/project/README.md'));
    }

    public function test_folders_with_keys_stay_closed_also_behind_a_pattern(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chatId = $this->chatOf($user, $agent);

        $this->post("/chats/{$chatId}/settings", ['letsReadOutside' => true]);

        foreach (['~/.npmrc', '/Users/ada/.claude', '/Users/ada/.*', '/Users/ada/*/config'] as $path) {
            $this->assertFalse($this->letsRead($agent, $path), $path);
        }
    }

    #[WritesRecords('an agent on a machine, which only a terminal there starts')]
    public function test_a_local_child_reads_outside_but_writes_only_in_its_folder(): void
    {
        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Agent'));
        $child = $this->childOf($agent);
        $onMachine = ['driver' => RelayDriver::class, 'model' => 'haiku'];

        Agent::query()->findOrFail($child->id)->forceFill($onMachine)->saveQuietly();

        $chatId = $this->chatOf($user, $agent);

        $this->assertFalse($this->isLineAllowed($child, 'cat /Users/ada/other/README.md'));

        $this->post("/chats/{$chatId}/settings", ['letsReadOutside' => true]);

        $this->assertTrue($this->isLineAllowed($child, 'cat /Users/ada/other/README.md'));
        $this->assertFalse($this->isLineAllowed($child, 'rm /Users/ada/other/README.md'));
        $this->assertFalse($this->isLineAllowed($child, 'cat /Users/ada/.ssh/config'));
    }

    public function test_a_user_keeps_it_quiet_that_the_copy_of_one_child_is_behind(): void
    {
        $user = $this->actor();
        $main = $this->agentActor();
        $child = $this->agentActor();
        $chatId = $this->chatOf($user, $main, $child);

        $prompt = $this->domain(CopyLagPrompt::class);

        $this->assertTrue($prompt->isWantedBy($child->actorId()));

        $this->post("/chats/{$chatId}/settings", ['notifiesWhenBehind' => false])->assertRedirect();

        $this->assertFalse($prompt->isWantedBy($child->actorId()));
        $this->assertTrue($prompt->isWantedBy($main->actorId()));
        $this->assertFalse($this->letsRead($main, '/Users/ada/project/README.md'));

        $this->post("/chats/{$chatId}/settings", ['notifiesWhenBehind' => true]);

        $this->assertTrue($prompt->isWantedBy($child->actorId()));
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
     * Whether a child agent of the agent may read the path.
     */
    private function letsRead(Actor $agent, string $path): bool
    {
        return $this->domain(OutsideReach::class)->letsRead($agent->actorId(), [$path]);
    }

    /**
     * A chat of the user and the agents, by its id.
     */
    private function chatOf(Actor $user, Actor ...$agents): string
    {
        return $this->openInbox('Talk', [$user, ...$agents])->id;
    }
}
