<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Routes;

use App\Engine\Records\RecordReference;
use Domain\Automation\Actions\SendMessage;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Http\Controllers\ShowAutomationChoicesController;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowAutomationChoicesController::class)]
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

        $actions = array_column($choices->json('actions'), null, 'value');

        $this->assertTrue($actions[SendMessage::KEY]['sendsToChat']);
        $this->assertSame(CheckTriggerData::COMMAND_LIMIT, $choices->json('limits.command'));
    }

    #[WritesRecords('more chats than one query may read, which takes longer than a test has')]
    public function test_a_user_with_more_chats_than_one_query_reads_gets_all_of_them(): void
    {
        $user = $this->actor();
        $chat = $this->inboxWith($user);
        $row = (array) DB::table('inboxes')->where('id', $chat->id)->first();
        $member = (array) DB::table('inbox_members')->where('inbox_id', $chat->id)->first();

        foreach (range(1, 520) as $number) {
            $id = Str::lower((string) Str::ulid());
            $ownNumber = array_intersect_key(['number' => 1000 + $number], $row);

            DB::table('inboxes')->insert([...$row, ...$ownNumber, 'id' => $id, 'label' => "Chat {$number}"]);
            DB::table('inbox_members')->insert([
                ...$member,
                ...array_intersect_key(['id' => Str::lower((string) Str::ulid())], $member),
                'inbox_id' => $id,
            ]);
        }

        $choices = $this->postJson('/automation-choices', ['place' => self::placeOf($chat)])->assertSuccessful();

        $this->assertStringContainsString('"Chat 1"', (string) $choices->getContent());
        $this->assertStringContainsString('"Chat 520"', (string) $choices->getContent());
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
