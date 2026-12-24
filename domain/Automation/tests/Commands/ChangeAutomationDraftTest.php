<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\ChangeAutomationDraft\ChangeAutomationDraftCommand;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Models\Inbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ChangeAutomationDraftCommand::class)]
final class ChangeAutomationDraftTest extends EngineTestCase
{
    use MakesAutomations;
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_the_user_and_an_agent_fill_in_the_same_draft_without_losing_a_change(): void
    {
        [$agent, $home, $user] = $this->workingHome();

        $draft = $this->draftIn(RecordReference::to(Inbox::class, $home)->toText());

        $this->asActor($agent, fn () => $this->changed($draft, [
            'trigger' => [
                'type' => 'time',
                'localTime' => '2027-02-01T10:00',
            ],
        ]));

        $this->asActor($user, fn () => $this->changed($draft, [
            'trigger' => ['timezone' => 'Europe/Amsterdam'],
            'title' => 'Morning',
        ]));

        $changed = $this->asActor($agent, fn () => $this->changed($draft, [
            'action' => ['key' => 'chat.send_message'],
        ]));

        $this->assertEquals([
            'title' => 'Morning',
            'trigger' => [
                'type' => 'time',
                'localTime' => '2027-02-01T10:00',
                'timezone' => 'Europe/Amsterdam',
            ],
            'action' => ['key' => 'chat.send_message'],
        ], $changed->fields);

        $this->assertSame($agent->actorId(), $changed->agent_actor_id->get());
        $this->assertSame(4, $changed->version);
    }

    public function test_a_field_given_as_null_is_forgotten_and_a_list_is_replaced(): void
    {
        $draft = $this->draftIn($this->deskOf($this->actor()), [
            'title' => 'Morning',
            'trigger' => [
                'type' => 'time',
                'repeat' => [
                    'type' => 'chosen_days',
                    'days' => [1, 2],
                ],
            ],
        ]);

        $changed = $this->changed($draft, [
            'title' => null,
            'trigger' => ['repeat' => ['days' => [5]]],
        ]);

        $this->assertEquals([
            'trigger' => [
                'type' => 'time',
                'repeat' => [
                    'type' => 'chosen_days',
                    'days' => [5],
                ],
            ],
        ], $changed->fields);
    }
}
