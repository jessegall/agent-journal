<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Mcp;

use App\Engine\Actors\CurrentActor;
use App\Mcp\JournalServer;
use Domain\Automation\Commands\DecideAutomationReach\DecideAutomationReachCommand;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Jobs\StartDueAutomations;
use Domain\Automation\Mcp\Tools\CreateAutomationTool;
use Domain\Automation\Mcp\Tools\RunAutomationTool;
use Domain\Automation\Mcp\Tools\SwitchAutomationTool;
use Domain\Automation\Mcp\Tools\UpdateAutomationTool;
use Domain\Automation\Models\Automation;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateAutomationTool::class)]
final class CreateAutomationToolTest extends EngineTestCase
{
    use MakesAutomations;
    use SeedsInbox;
    use UsesAutomationTools;

    public function test_an_agent_check_waits_for_its_owner_and_a_new_command_asks_again(): void
    {
        [$agent, , $user] = $this->workingHome();
        $definition = self::creation();
        unset($definition['title']);
        $definition['trigger'] = [
            'type' => 'check',
            'explanation' => 'Looks and changes nothing.',
            'target' => $this->sharedDesk(),
            'command' => 'npm test',
            'everyMinutes' => 5,
        ];

        $this->asActor($agent, static function () use ($definition): void {
            JournalServer::tool(CreateAutomationTool::class, $definition)->assertHasNoErrors();
        });

        $automation = Automation::query()->sole();
        $this->assertSame(ReachDecision::Pending, $automation->decision);
        $this->assertTrue($automation->check_at->isEmpty());
        $this->assertNotSame('', $automation->title);

        $approval = new DecideAutomationReachCommand($automation->id, $automation->version, true);
        $this->asActor($user, fn () => $this->dispatch($approval));
        $automation->refresh();

        $this->assertSame(ReachDecision::Approved, $automation->decision);
        $this->assertTrue($automation->check_at->isDefined());

        unset($definition['requestKey']);
        $definition['trigger']['command'] = 'npm run lint';
        $definition['automation'] = $automation->id;
        $definition['version'] = $automation->version;

        $this->asActor($agent, static function () use ($definition): void {
            JournalServer::tool(UpdateAutomationTool::class, $definition)->assertHasNoErrors();
        });

        $automation->refresh();
        $this->assertSame(ReachDecision::Pending, $automation->decision);
        $this->assertTrue($automation->check_at->isEmpty());
        $this->assertSame('npm run lint', $automation->trigger->check()->get()->command);
    }

    public function test_an_agent_makes_one_that_repeats_every_twenty_minutes(): void
    {
        [$agent] = $this->workingHome();
        $definition = self::creation();
        $definition['limit'] = 'none';
        $definition['trigger']['repeat'] = [
            'type' => 'minutes',
            'minutes' => 20,
        ];

        $this->asActor($agent, static function () use ($definition): void {
            JournalServer::tool(CreateAutomationTool::class, $definition)->assertHasNoErrors();
        });

        $automation = Automation::query()->sole();

        foreach (['09:00', '09:20', '09:40'] as $time) {
            $this->travelTo("2027-02-01T{$time}:00+00:00");

            $this->app->make(CurrentActor::class)->withoutActor(
                fn () => $this->app->call([new StartDueAutomations(), 'handle']),
            );
        }

        $this->assertSame(3, $automation->runs()->where('status', RunStatus::Succeeded)->count());
    }

    public function test_a_reminder_uses_its_verified_chat_and_wakes_the_agent(): void
    {
        [$agent, $home] = $this->workingHome();

        Queue::fake([ReplyToMessage::class]);

        $automation = $this->createdBy($agent);

        $this->assertSame("inbox:{$home}", $automation->place);
        $this->assertSame(AutomationStatus::On, $automation->status);

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(CreateAutomationTool::class, self::creation())
                ->assertHasNoErrors()->assertSee($automation->id);
        });

        $this->assertDatabaseCount('automations', 1);

        $this->travel(61)->minutes();

        $this->app->call([new StartDueAutomations(), 'handle']);

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $home,
            'body' => 'Check the release.',
        ]);

        Queue::assertPushed(ReplyToMessage::class, 1);
    }

    public function test_even_a_chat_the_agent_can_write_needs_approval_when_it_is_not_the_current_chat(): void
    {
        [$agent, , $user] = $this->workingHome();
        $other = $this->openInbox('Other', [$user, $agent]);

        $this->asActor($agent, static function () use ($other): void {
            JournalServer::tool(CreateAutomationTool::class, [
                ...self::creation(),
                'place' => "inbox:{$other->id}",
            ])
                ->assertHasNoErrors();
        });

        $automation = Automation::query()->sole();

        $this->assertSame(AutomationStatus::NeedsYou, $automation->status);
        $this->assertSame($other->id, $automation->action->input['to']);

        $this->asActor($agent, static function () use ($automation): void {
            $target = [
                'automation' => $automation->id,
                'version' => $automation->version,
            ];

            JournalServer::tool(SwitchAutomationTool::class, [
                ...$target,
                'isOn' => true,
            ])->assertHasErrors();

            JournalServer::tool(RunAutomationTool::class, [
                ...$target,
                'requestKey' => 'now',
            ])->assertHasErrors();
        });

        $approval = new DecideAutomationReachCommand($automation->id, $automation->version, true);

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->dispatch($approval)),
            AuthorizationException::class,
        );

        $this->travel(61)->minutes();

        $this->app->call([new StartDueAutomations(), 'handle']);

        $this->assertDatabaseCount('automation_runs', 0);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_a_change_of_frequency_asks_again_but_pausing_keeps_approval(): void
    {
        [$agent, , $user] = $this->workingHome();
        $other = $this->openInbox('Other', [$agent, $user]);

        $definition = [
            ...self::creation(),
            'action' => [
                'key' => 'chat.send_message',
                'input' => [
                    'text' => 'Check the release.',
                    'to' => $other->id,
                ],
            ],
        ];

        $this->asActor($agent, static function () use ($definition): void {
            JournalServer::tool(CreateAutomationTool::class, $definition)->assertHasNoErrors();
        });

        $automation = Automation::query()->sole();

        $this->dispatch(new DecideAutomationReachCommand($automation->id, $automation->version, true));

        $automation->refresh();

        $this->assertSame(ReachDecision::Approved, $automation->decision);

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(SwitchAutomationTool::class, [
                'automation' => $automation->id,
                'version' => $automation->version,
                'isOn' => false,
            ])->assertHasNoErrors();
        });

        $automation->refresh();

        $this->assertSame(ReachDecision::Approved, $automation->decision);
        $this->assertSame(AutomationStatus::Off, $automation->status);

        unset($definition['requestKey']);

        $this->asActor($agent, static function () use ($automation, $definition): void {
            JournalServer::tool(UpdateAutomationTool::class, [
                ...$definition,
                'automation' => $automation->id,
                'version' => $automation->version,
                'limit' => 'daily',
            ])->assertHasNoErrors();
        });

        $automation->refresh();

        $this->assertSame(ReachDecision::Pending, $automation->decision);
        $this->assertSame(AutomationStatus::NeedsYou, $automation->status);
    }

    public function test_a_word_automation_created_by_an_agent_cannot_trigger_itself(): void
    {
        [$agent, $home] = $this->workingHome();

        Queue::fake([ReplyToMessage::class]);

        $this->asActor($agent, static function (): void {
            JournalServer::tool(CreateAutomationTool::class, [
                ...self::creation(),
                'trigger' => [
                    'type' => 'said',
                    'phrase' => 'blocked',
                ],
                'action' => [
                    'key' => 'chat.send_message',
                    'input' => ['text' => 'Still blocked.'],
                ],
                'limit' => 'none',
            ])->assertHasNoErrors();
        });

        $automation = Automation::query()->sole();

        $this->assertSame("inbox:{$home}", $automation->place);

        $this->domain(InboxesApi::class)->send($home, 'Blocked!');

        $this->assertDatabaseCount('messages', 2);

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $home,
            'body' => 'Still blocked.',
        ]);

        $runs = $automation->runs()->orderBy('id')->get();

        $this->assertSame([RunStatus::Succeeded, RunStatus::Stopped], $runs->pluck('status')->all());
        $this->assertSame([RunCause::Said, RunCause::Said], $runs->pluck('cause')->all());
    }

    #[TestWith([true, false], 'the user cannot use it')]
    #[TestWith([false, true], 'the agent cannot use it')]
    public function test_a_chat_that_nobody_could_approve_is_refused(bool $hasAgent, bool $hasUser): void
    {
        [$agent, , $user] = $this->workingHome();
        $members = [...($hasAgent ? [$agent] : []), ...($hasUser ? [$user] : [])];
        $other = $this->openInbox('Other', $members);

        $this->asActor($agent, static function () use ($other): void {
            JournalServer::tool(CreateAutomationTool::class, [
                ...self::creation(),
                'place' => "inbox:{$other->id}",
            ])
                ->assertHasErrors([__('automation.refused.unavailable_to_agent')]);
        });

        $this->assertDatabaseCount('automations', 0);
    }

    public function test_an_action_outside_the_chat_needs_approval(): void
    {
        [$agent] = $this->workingHome();

        $this->asActor($agent, static function (): void {
            JournalServer::tool(CreateAutomationTool::class, [
                ...self::creation(),
                'action' => [
                    'key' => 'desks.note',
                    'input' => ['text' => 'Check the release.'],
                ],
            ])->assertHasNoErrors();
        });

        $this->assertSame(AutomationStatus::NeedsYou, Automation::query()->sole()->status);
    }

    public function test_an_agent_cannot_supply_its_own_actor_or_approval(): void
    {
        [$agent] = $this->workingHome();

        $this->asActor($agent, static function (): void {
            JournalServer::tool(CreateAutomationTool::class, [
                ...self::creation(),
                'actorId' => 'someone-else',
                'approval' => true,
            ])->assertHasErrors([__('core.mcp.unknown_arguments', ['names' => 'actorId, approval'])]);
        });

        $this->assertDatabaseCount('automations', 0);
    }

    public function test_one_for_another_chat_of_the_user_stands_there_and_runs_there_once_the_user_approved_it(): void
    {
        [$agent, $home, $user] = $this->workingHome();
        $chat = $this->chatOf($user, $this->agentActor());

        Queue::fake([ReplyToMessage::class]);

        $automation = $this->createdIn($chat, $agent);

        $this->assertSame(["inbox:{$chat}", $agent->actorId()], [$automation->place, $automation->actor_id]);
        $this->assertSame(AutomationStatus::NeedsYou, $automation->status);

        $this->travel(61)->minutes();
        $this->app->call([new StartDueAutomations(), 'handle']);

        $this->assertDatabaseCount('messages', 0);

        $this->travelTo('2027-02-01T08:00:00Z');
        $this->decided($automation, $user, true);
        $this->travel(61)->minutes();
        $this->app->call([new StartDueAutomations(), 'handle']);

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $chat,
            'body' => 'Check the release.',
        ]);
        $this->assertDatabaseMissing('messages', ['inbox_id' => $home]);
        $this->assertSame(AutomationStatus::Done, $automation->refresh()->status);
    }

    public function test_the_chat_of_another_user_is_refused_also_when_the_agent_takes_part_in_it(): void
    {
        [$agent] = $this->workingHome();
        $stranger = $this->newActor();
        $chats = [$this->chatOf($stranger), $this->chatOf($stranger, $agent), 'inbox:unknown'];

        $this->asActor($agent, static function () use ($chats): void {
            foreach ($chats as $chat) {
                JournalServer::tool(CreateAutomationTool::class, [
                    ...self::creation(),
                    'chat' => $chat,
                ])->assertHasErrors([__('automation.refused.not_your_users_chat')]);
            }
        });

        $this->assertDatabaseCount('automations', 0);
    }

    public function test_a_chat_the_agent_is_not_in_is_no_way_to_listen_there_and_send_elsewhere(): void
    {
        [$agent, $home, $user] = $this->workingHome();
        $chat = $this->chatOf($user);

        $this->asActor($agent, static function () use ($chat, $home): void {
            JournalServer::tool(CreateAutomationTool::class, [
                ...self::creation(),
                'chat' => $chat,
                'trigger' => [
                    'type' => 'said',
                    'phrase' => 'blocked',
                ],
                'action' => [
                    'key' => 'chat.send_message',
                    'input' => [
                        'text' => 'Somebody is blocked.',
                        'to' => $home,
                    ],
                ],
            ])->assertHasErrors([__('automation.refused.unavailable_to_agent')]);
        });

        $this->assertDatabaseCount('automations', 0);
    }

    public function test_the_automation_stops_once_the_user_leaves_the_other_chat(): void
    {
        [$agent, , $user] = $this->workingHome();
        $chat = $this->chatOf($user, $this->agentActor());
        $automation = $this->decided($this->createdIn($chat, $agent), $user, true);

        $this->assertSame(AutomationStatus::On, $automation->status);

        $this->dispatch(new RemoveInboxMemberCommand($chat, $user->actorId()));

        $this->assertSame(AutomationStatus::NeedsYou, $automation->refresh()->status);
    }

    public function test_naming_its_own_chat_asks_no_approval(): void
    {
        [$agent, $home] = $this->workingHome();

        $this->assertSame(AutomationStatus::On, $this->createdIn($home, $agent)->status);
    }
}
