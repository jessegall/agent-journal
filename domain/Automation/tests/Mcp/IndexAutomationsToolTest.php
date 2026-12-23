<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Mcp\Tools\IndexAutomationsTool;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(IndexAutomationsTool::class)]
final class IndexAutomationsToolTest extends EngineTestCase
{
    use UsesAutomationTools;

    public function test_the_index_only_pages_the_automations_in_the_current_chat(): void
    {
        [$agent] = $this->workingHome();
        $automation = $this->createdBy($agent);

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(IndexAutomationsTool::class, [
                'number' => $automation->number,
                'filter' => 'on',
            ])
                ->assertHasNoErrors()->assertSee(['"title":"Release check"', '"total":1']);

            JournalServer::tool(IndexAutomationsTool::class, ['place' => 'inbox:other'])
                ->assertHasErrors([__('automation.refused.outside_home')]);
        });
    }

    public function test_matching_a_number_does_not_bypass_the_current_chat(): void
    {
        [$agent] = $this->workingHome();
        $automation = $this->createdBy($agent);
        $other = $this->domain(InboxesApi::class)->create(label: 'Other', members: [$agent]);

        $this->workInRun($agent, $other->id);

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(IndexAutomationsTool::class, ['number' => $automation->number])
                ->assertHasNoErrors()->assertSee('"total":0')->assertDontSee($automation->title);
        });
    }

    public function test_in_another_chat_an_agent_that_is_not_in_it_only_finds_what_it_made(): void
    {
        [$agent, , $user] = $this->workingHome();
        $chat = $this->chatOf($user);

        $this->createdIn($chat, $agent);

        $values = CreateAutomationData::validateAndCreate([
            ...self::definition(),
            'title' => 'Private watch',
            'place' => "inbox:{$chat}",
        ]);

        $this->asActor($user, fn () => $this->dispatch(new CreateAutomationCommand($values)));

        $this->asActor($agent, static function () use ($agent, $chat): void {
            JournalServer::tool(IndexAutomationsTool::class, ['chat' => $chat])
                ->assertHasNoErrors()
                ->assertSee(['"title":"Release check"', '"total":1', "\"makerId\":\"{$agent->actorId()}\""])
                ->assertDontSee('Private watch');

            JournalServer::tool(IndexAutomationsTool::class)->assertHasNoErrors()->assertSee('"total":0');
        });
    }
}
