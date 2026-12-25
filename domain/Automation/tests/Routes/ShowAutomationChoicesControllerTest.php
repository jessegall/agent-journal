<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Routes;

use App\Engine\Records\RecordReference;
use Domain\Automation\Actions\SendMessage;
use Domain\Automation\Http\Controllers\ShowAutomationChoicesController;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Auth\AuthenticationException;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ShowAutomationChoicesController::class)]
final class ShowAutomationChoicesControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_member_reads_what_the_form_of_a_chat_offers(): void
    {
        $user = $this->actor();
        $chat = $this->inboxWith($user);

        $choices = $this->postJson('/automation-choices', ['place' => self::placeOf($chat)])->assertSuccessful();

        $this->assertContains(SendMessage::KEY, $choices->json('actions.*.value'));
        $this->assertSame([$user->actorId()], $choices->json('speakers.*.value'));
        $this->assertContains('tasks.completed', $choices->json('events.*.value'));

        $actions = array_column($choices->json('actions'), null, 'value');

        $this->assertTrue($actions[SendMessage::KEY]['sendsToChat']);
        $this->assertSame('for', $actions['tasks.create']['joints']['holder']);
        $this->assertSame('todos', $actions['tasks.create']['icon']);
    }

    public function test_someone_outside_the_chat_gets_no_form(): void
    {
        $chat = $this->inboxWith($this->actor());

        $this->actor();
        $this->withExceptionHandling();

        $this->postJson('/automation-choices', ['place' => self::placeOf($chat)])->assertForbidden();
    }

    public function test_words_that_name_no_chat_are_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->postJson('/automation-choices', ['place' => 'nowhere'])->assertNotFound();
    }

    public function test_only_who_is_signed_in_reads_the_choices(): void
    {
        $this->assertThrows(fn () => $this->postJson('/automation-choices'), AuthenticationException::class);
    }

    private static function placeOf(InboxResource $chat): string
    {
        return RecordReference::to(Inbox::class, $chat->id)->toText();
    }
}
