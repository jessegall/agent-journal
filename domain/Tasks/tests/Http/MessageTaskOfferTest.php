<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Http;

use App\Engine\Domains\Journal;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Http\Data\DialogReferenceData;
use App\Http\Support\TextWordsOfferReader;
use Domain\Chat\Contracts\WordsOffer;
use Domain\Comments\Http\CommentsReaderExtension;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Http\Dialogs\NewTaskDialog;
use Domain\Tasks\Http\Extensions\MessageTaskOffer;
use Domain\Tasks\Http\Extensions\TextTaskOffer;
use Domain\Tasks\TasksDomain;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\DockCards\Bookmark;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesOutDomains;
use Tests\Support\SeedsBookmarks;

#[Tests(MessageTaskOffer::class, TextTaskOffer::class, CommentsReaderExtension::class, NewTaskDialog::class, TextWordsOfferReader::class)]
final class MessageTaskOfferTest extends EngineTestCase
{
    use LeavesOutDomains;
    use SeedsBookmarks;
    use SeedsInbox;

    public function test_a_chat_offers_a_task_of_chosen_words(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $dialog = DialogReferenceData::to(NewTaskDialog::class);

        $this->get(route('chats.show', $chat->id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('wordsOffers', static function (Collection $offers) use ($dialog): bool {
                $offer = $offers->firstWhere('component.path', 'components/words/MessageTaskOffer');

                return $offer['component']['owner'] === 'Tasks' && $offer['dialog']['key'] === $dialog->key;
            })
            ->etc());
    }

    public function test_without_tasks_nothing_offers_one(): void
    {
        $record = RecordReference::to(Bookmark::class, 'b1');

        $this->assertNotSame([], $this->app->make(TextWordsOfferReader::class)->offersOn($record));

        $journal = new Journal($this->domainsWithout(TasksDomain::class), $this->app->make(ReflectorFactory::class));

        $this->assertSame([], new TextWordsOfferReader($journal)->offersOn($record));
        $this->assertNotContains(MessageTaskOffer::class, $journal->extensions()->implementing(WordsOffer::class)->all());
    }

    public function test_the_dialog_is_the_form_of_a_new_task_over_any_page(): void
    {
        $user = $this->actor();
        $chat = $this->openInbox('Talk', [$user]);
        $dialog = DialogReferenceData::to(NewTaskDialog::class);

        $this->assertDialog(route('chats.show', $chat->id), $dialog, static fn (AssertableInertia $page) => $page
            ->where('dialog.title', __('tasks.creation_forms.title'))
            ->where('dialog.fields.1.name', 'brief')
            ->where('dialog.fields.3.value', $user->actorId())
            ->where('dialog.fields.4.value', 'none'));
    }
}
