<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use App\Http\Requests\DialogRequest;
use Domain\Chat\Http\Dialogs\ChatUsersDialog;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatUsersDialog::class)]
final class ChatUsersDialogTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_another_user_is_invited_gets_another_right_and_is_taken_out_again(): void
    {
        $guest = $this->newActor();

        $this->actor();

        $inboxes = $this->domain(InboxesApi::class);
        $chatId = $this->openInbox('Talk', [$this->current()->actor()])->id;

        $this->assertSame([true, false, false], $this->chosen($chatId));

        $this->choose($chatId, 1);

        $this->assertSame([false, true, false], $this->chosen($chatId));
        $this->assertEmpty($inboxes->findMany(InboxFilters::writableBy($guest)->only($chatId)));

        $this->choose($chatId, 2);
        $this->assertSame([false, false, true], $this->chosen($chatId));

        $this->choose($chatId, 0);

        $inbox = $inboxes->findMany(InboxFilters::all()->withMembers()->only($chatId))[$chatId];

        $this->assertNotContains($guest->actorId(), $inbox->memberActorIds());
    }

    public function test_someone_who_reads_along_opens_no_such_dialog(): void
    {
        $guest = $this->newActor();
        $inboxId = $this->openInbox('Talk', [$this->actor()])->id;

        $this->dispatch(new AddInboxMemberCommand($inboxId, $guest->actorId(), InboxAccess::Read));

        $this->withExceptionHandling()->actingAs($guest);

        $this->get('/files', [
            DialogRequest::DIALOG => DialogReferenceData::forRecord(ChatUsersDialog::class, $inboxId)->key,
            DialogRequest::RECORD => $inboxId,
        ])->assertNotFound();
    }

    public function test_every_member_gets_the_choices(): void
    {
        $member = $this->newActor();
        $owner = $this->actor();
        $memberIds = [$owner->actorId(), $member->actorId()];
        $data = CreateInboxData::new('Talk');
        $chatId = $this->dispatch(new CreateInboxCommand($data, $memberIds, new Some($owner->actorId())))->id;

        $this->actingAs($member);

        $this->current()->actAs($member);

        $this->assertDialog(
            '/files',
            DialogReferenceData::forRecord(ChatUsersDialog::class, $chatId),
            static fn (AssertableInertia $page) => $page->has('dialog.users', 1),
        );
    }

    /**
     * Which of the choices of the only other user stands now.
     *
     * @param  string  $chatId
     * @return list<bool>
     */
    private function chosen(string $chatId): array
    {
        return array_column($this->choicesOf($chatId), 'isCurrent');
    }

    /**
     * @param  string  $chatId
     * @param  int  $choice
     * @return void
     */
    private function choose(string $chatId, int $choice): void
    {
        $this->from('/chats')->post($this->choicesOf($chatId)[$choice]['action']['href'])->assertRedirect('/chats');
    }

    /**
     * The choices of the only other user, as the dialog gives them.
     *
     * @param  string  $chatId
     * @return list<array<string, mixed>>
     */
    private function choicesOf(string $chatId): array
    {
        $choices = [];

        $dialog = DialogReferenceData::forRecord(ChatUsersDialog::class, $chatId);

        $this->assertDialog('/files', $dialog, static function (AssertableInertia $page) use (&$choices): void {
            $choices = $page->has('dialog.users', 1)->toArray()['props']['dialog']['users'][0]['choices'];
        });

        return $choices;
    }
}
