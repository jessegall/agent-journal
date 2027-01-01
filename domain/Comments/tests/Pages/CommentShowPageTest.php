<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Http\Data\DialogReferenceData;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Http\CommentReplyForm;
use Domain\Comments\Http\Pages\CommentShowPage;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(CommentShowPage::class)]
final class CommentShowPageTest extends EngineTestCase
{
    use CommentsOnBookmark;
    use OpensRecordMenus;
    use SeedsInbox;

    private const string REPLY = 'Done.';

    public function test_the_comment_shows_beside_the_list(): void
    {
        $comment = $this->comment();

        $this->get("/comments/{$comment->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $comment->id)
            ->where('detail.component.path', 'components/reader/RecordReader')
            ->where('reader.title', __('comments.comment_label', ['number' => $comment->number]))
            ->where('recordComments.sectionPart.comments.comments.0.text', 'This needs a test.')
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where('groups.0.items.0.label', 'Reply')
            )));
    }

    public function test_a_comment_on_a_chat_opens_for_every_user(): void
    {
        $this->actor();

        $chat = RecordReference::to(Inbox::class, $this->inboxWith($this->actor())->id);
        $comment = $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Only for us', $chat->toText())));

        $this->actor();

        $this->get("/comments/{$comment->id}")->assertOk();
    }

    public function test_the_reply_form_replies_to_the_comment(): void
    {
        $comment = $this->comment();
        $forms = $this->menuOn($this->get("/comments/{$comment->id}"))['forms'];

        $reply = array_find(
            $forms,
            static fn (array $form): bool => $form['dialog']['key'] === DialogReferenceData::to(
                CommentReplyForm::class,
            )->key,
        );

        $this->from("/comments/{$comment->id}")
            ->post($reply['url'], ['text' => self::REPLY])
            ->assertRedirect("/comments/{$comment->id}");

        $this->assertDatabaseHas('comments', [
            'text' => self::REPLY,
            'parent_comment_id' => $comment->id,
        ]);
    }

    public function test_the_comment_opens_the_record_it_is_on(): void
    {
        $this->actor();

        $bookmark = $this->bookmark();
        $data = CreateCommentData::new(text: 'This needs a test.', record: "bookmark:{$bookmark->id}");
        $comment = $this->dispatch(new CreateCommentCommand($data));

        $this->get("/comments/{$comment->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where(
                        'groups',
                        fn (Collection $groups): bool => $groups->flatten()->containsStrict(route('bookmarks.show', $bookmark->id)),
                    )
            )));
    }

    #[WritesRecords('a comment whose record is gone, as they stayed before the upgrade')]
    public function test_a_comment_on_a_record_that_is_gone_offers_no_way_to_open_it(): void
    {
        $comment = $this->comment();

        DB::table('fixture_bookmarks')->delete();

        $this->get("/comments/{$comment->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where(
                        'groups',
                        fn (Collection $groups): bool => $groups->flatten()->doesntContainStrict('Open bookmark'),
                    )
            )));
    }

    public function test_deleting_the_comment_asks_with_its_first_words(): void
    {
        $record = $this->bookmarkOf($this->actor());
        $text = str_repeat('word ', 20);
        $comment = $this->dispatch(new CreateCommentCommand(CreateCommentData::new($text, $record)));

        $menu = $this->menuOn($this->get("/comments/{$comment->id}"));
        $delete = array_last($menu['groups'])['items'][0]['action']['page'];

        $words = Str::limit(Str::squish($text), 37);

        $this->assertSame(__('comments.actions.delete_question', ['name' => $words]), $delete['confirm']);
        $this->assertLessThanOrEqual(40, Str::length($words));
    }

    public function test_an_unknown_comment_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/comments/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }
}
