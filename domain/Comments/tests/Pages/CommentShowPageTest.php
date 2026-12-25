<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Pages;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\DialogReferenceData;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Http\CommentReplyForm;
use Domain\Comments\Http\Pages\CommentShowPage;
use Domain\Comments\Resources\CommentResource;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(CommentShowPage::class)]
final class CommentShowPageTest extends EngineTestCase
{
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
            ->where('reader.sectionPart.comments.comments.0.text', 'This needs a test.')
            ->where('reader.menu.groups.0.items.0.label', 'Reply'));
    }

    public function test_it_shows_the_words_it_is_about_its_answers_and_the_title_of_its_record(): void
    {
        $this->actor();

        $document = $this->dispatch(new CreateDocumentCommand(
            CreateDocumentData::new(title: 'How to install', body: 'Copy the files first.'),
        ));

        $data = CreateCommentData::new('Which files?', "document:{$document->id}")->withQuote('the files');
        $comment = $this->dispatch(new CreateCommentCommand($data));
        $answer = $this->dispatch(new CreateCommentCommand($data, new Some($comment->id)));
        $address = route('documents.show', $document->id)."#comment-{$comment->id}";

        foreach ([$comment, $answer] as $position => $shown) {
            $this->get("/comments/{$shown->id}")->assertInertia(fn (AssertableInertia $page) => $page
                ->where("reader.fields.{$position}.value", 'How to install')
                ->where("reader.fields.{$position}.href", $address)
                ->where('reader.sectionPart.recordHref', $address)
                ->where('reader.sectionPart.comments.comments.0.quote', 'the files')
                ->where('reader.sectionPart.comments.comments.1.key', $answer->id));
        }
    }

    public function test_a_comment_on_a_chat_opens_only_for_who_may_open_that_chat(): void
    {
        $this->actor();

        $chat = RecordReference::to(Inbox::class, $this->inboxWith($this->actor())->id);
        $comment = $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Only for us', $chat->toText())));

        $this->withExceptionHandling();

        $this->get("/comments/{$comment->id}")->assertOk();

        $this->actor();

        $this->get("/comments/{$comment->id}")->assertNotFound();
        $this->get('/comments')->assertOk()->assertDontSee('Only for us');
    }

    public function test_the_reply_form_replies_to_the_comment(): void
    {
        $comment = $this->comment();
        $forms = $this->get("/comments/{$comment->id}")->inertiaProps('reader.menu.forms');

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

    public function test_the_comment_opens_the_task_it_is_on(): void
    {
        $this->actor();

        $task = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Write the test', brief: 'With a fixture.')),
        );

        $comment = $this->dispatch(
            new CreateCommentCommand(CreateCommentData::new(text: 'This needs a test.', record: "task:{$task->id}")),
        );

        $this->get("/comments/{$comment->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'reader.menu.groups',
                fn (Collection $groups): bool => $groups->flatten()->containsStrict(route('tasks.show', $task->id)),
            ));
    }

    public function test_a_comment_on_a_record_that_is_gone_offers_no_way_to_open_it(): void
    {
        $comment = $this->comment();

        $this->get("/comments/{$comment->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'reader.menu.groups',
                fn (Collection $groups): bool => $groups->flatten()->doesntContainStrict(
                    __('tasks.addressed_record.open_label'),
                ),
            ));
    }

    public function test_an_unknown_comment_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/comments/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function comment(): CommentResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateCommentCommand(
                CreateCommentData::new(text: 'This needs a test.', record: 'task:01JAAAAAAAAAAAAAAAAAAAAAAA'),
            ),
        );
    }
}
