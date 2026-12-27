<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\AskForAutomation\AskForAutomationCommand;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AskForAutomationCommand::class)]
final class AskForAutomationTest extends EngineTestCase
{
    use UsesAutomationTools;

    public function test_the_agent_gets_the_words_with_a_new_draft_to_fill_in_and_the_user_sees_that_draft(): void
    {
        [$agent, $home, $user] = $this->workingHome();

        $this->recordEvents();

        $response = $this->post(route('automation_wishes.store'), [
            'place' => self::chat($home),
            'body' => 'Every weekday at 9, look for new errors.',
            'timezone' => 'Europe/London',
        ]);

        $draft = AutomationDraft::query()->sole();

        $response->assertRedirect(route('automation_drafts.show', $draft->id));

        $this->assertSame([], $draft->fields);
        $this->assertSame($user->actorId(), $draft->actor_id);
        $this->assertSame($agent->actorId(), $draft->agent_actor_id->get());
        $this->assertSame(['Every weekday at 9, look for new errors.'], $this->bodiesIn($home));

        $this->assertRaised(
            AgentNoticeHeld::class,
            static fn (AgentNoticeHeld $held): bool => $held->actorId === $agent->actorId(),
        );
    }

    /**
     * What stands in the chat.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function bodiesIn(string $inboxId): array
    {
        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($inboxId));

        return $messages->pluck('body')->values()->all();
    }

    /**
     * The chat as a place.
     */
    private static function chat(string $inboxId): string
    {
        return RecordReference::to(Inbox::class, $inboxId)->toText();
    }
}
