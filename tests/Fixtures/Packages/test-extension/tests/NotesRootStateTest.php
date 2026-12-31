<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\ToolRuleType;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\TestExtension\Events\NoteCreated;
use Domain\TestExtension\States\NotesRootState;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Facades\Event;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NotesRootState::class)]
final class NotesRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_state_declares_which_written_commands_to_refuse(): void
    {
        $rules = new NotesRootState()->toolRules(ToolCaller::ofRun('run-1'));

        $this->assertSame(ToolRuleType::RefusedCommands, $rules[0]->type);
        $this->assertSame('git', $rules[0]->refusedCommands[0]->program);
        $this->assertSame(['push', '*', 'main'], $rules[0]->refusedCommands[0]->words);
    }

    public function test_the_agent_of_a_new_note_is_told_once_that_it_is_kept(): void
    {
        $held = [];
        Event::listen(AgentNoticeHeld::class, static function (AgentNoticeHeld $event) use (&$held): void {
            $held[] = $event->actorId;
        });
        $agent = $this->agentActor()->actorId();

        event(new NoteCreated('note-1', $agent));

        $this->assertSame([$agent], $held);
    }

    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
