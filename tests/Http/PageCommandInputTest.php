<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Actions\PageCommandInput;
use App\Http\Actions\ReaderActionAddress;
use Domain\Books\Commands\MoveBookChapter\MoveBookChapterCommand;
use Domain\Books\Tests\Support\SeedsBooks;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PageCommandInput::class)]
final class PageCommandInputTest extends EngineTestCase
{
    use SeedsBooks;
    use SeedsInbox;

    public function test_a_record_that_may_be_left_out_counts_under_its_own_name_and_its_short_one(): void
    {
        $this->actor();

        $book = $this->book(['One', 'Two', 'Three']);
        $address = ReaderActionAddress::of(MoveBookChapterCommand::class, $book->id);

        $this->post($address, [
            'chapter' => $this->chapterId($book, 'One'),
            'previous' => $this->chapterId($book, 'Three'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Two', 'Three', 'One'], array_keys($this->contentsOf($book)));

        $this->post($address, [
            'chapter' => $this->chapterId($book, 'Two'),
            'previousId' => $this->chapterId($book, 'One'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Three', 'One', 'Two'], array_keys($this->contentsOf($book)));
    }

    public function test_a_list_where_the_id_belongs_is_refused_and_changes_nothing(): void
    {
        $this->withExceptionHandling();
        $this->actor();

        $book = $this->book(['One', 'Two']);

        $response = $this->post(ReaderActionAddress::of(MoveBookChapterCommand::class, $book->id), [
            'chapter' => $this->chapterId($book, 'One'),
            'previous' => ['a list'],
        ]);

        $this->assertLessThan(500, $response->status());
        $this->assertSame(['One', 'Two'], array_keys($this->contentsOf($book)));
    }

    public function test_a_whole_number_that_may_be_left_out_counts_and_words_in_its_place_are_refused(): void
    {
        $this->withExceptionHandling();

        $inbox = $this->openInbox('Talk', [$this->actor()]);
        $address = ReaderActionAddress::of(RenameInboxCommand::class, $inbox->id);

        $refused = $this->post($address, ['label' => 'Later', 'expectedRevision' => 'words']);

        $this->assertLessThan(500, $refused->status());
        $this->assertDatabaseHas('inboxes', ['id' => $inbox->id, 'label' => 'Talk']);

        $this->post($address, [
            'label' => 'Release',
            'expectedRevision' => (string) Inbox::query()->findOrFail($inbox->id)->label_revision,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('inboxes', ['id' => $inbox->id, 'label' => 'Release']);
    }
}
