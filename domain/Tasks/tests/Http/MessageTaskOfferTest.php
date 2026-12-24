<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Http;

use App\Engine\Domains\Journal;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\RecordReaderData;
use App\Http\Support\TextWordsOfferReader;
use Domain\Chat\Contracts\WordsOffer;
use Domain\Comments\Data\TextCommentsData;
use Domain\Comments\Http\CommentsReaderExtension;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Models\Document;
use Domain\Tasks\Data\TextTaskOfferData;
use Domain\Tasks\Http\Dialogs\NewTaskDialog;
use Domain\Tasks\Http\Extensions\MessageTaskOffer;
use Domain\Tasks\Http\Extensions\TextTaskOffer;
use Domain\Tasks\TasksDomain;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesOutDomains;

#[Tests(MessageTaskOffer::class, TextTaskOffer::class, CommentsReaderExtension::class, NewTaskDialog::class, TextWordsOfferReader::class)]
final class MessageTaskOfferTest extends EngineTestCase
{
    use LeavesOutDomains;

    public function test_a_chat_offers_a_task_of_chosen_words(): void
    {
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()]);
        $dialog = DialogReferenceData::to(NewTaskDialog::class);

        $this->get(route('chats.show', $chat->id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('wordsOffers', static function (Collection $offers) use ($dialog): bool {
                $offer = $offers->firstWhere('component.path', 'components/words/MessageTaskOffer');

                return $offer['component']['owner'] === 'Tasks' && $offer['dialog']['key'] === $dialog->key;
            })
            ->etc());
    }

    public function test_the_text_of_a_document_offers_a_task_that_names_the_document(): void
    {
        $this->actor();

        $data = CreateDocumentData::new(title: 'Notes', abstract: 'Short.', body: 'Copy the files first.');
        $document = $this->dispatch(new CreateDocumentCommand($data));

        $record = RecordReference::to(Document::class, $document->id);
        $reader = $this->app->make(CommentsReaderExtension::class)->addTo(RecordReaderData::titled('Notes'), $record);

        $this->assertInstanceOf(TextCommentsData::class, $reader->textPart);
        $this->assertEquals([TextTaskOfferData::onRecord($record)], $reader->textPart->offers);

        $this->get(route('documents.show', $document->id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('wordsOffers.0.component.path', 'components/words/TextTaskOffer')
            ->where('wordsOffers.0.record', "document:{$document->id}"));
    }

    public function test_without_tasks_nothing_offers_one(): void
    {
        $record = RecordReference::to(Document::class, 'd1');

        $this->assertNotSame([], $this->app->make(TextWordsOfferReader::class)->offersOn($record));

        $journal = new Journal($this->domainsWithout(TasksDomain::class), $this->app->make(ReflectorFactory::class));

        $this->assertSame([], new TextWordsOfferReader($journal)->offersOn($record));
        $this->assertNotContains(MessageTaskOffer::class, $journal->extensions()->implementing(WordsOffer::class)->all());
    }

    public function test_the_dialog_is_the_form_of_a_new_task_over_any_page(): void
    {
        $user = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user]);
        $dialog = DialogReferenceData::to(NewTaskDialog::class);

        $this->assertDialog(route('chats.show', $chat->id), $dialog, static fn (AssertableInertia $page) => $page
            ->where('dialog.title', __('tasks.creation_forms.title'))
            ->where('dialog.fields.1.name', 'brief')
            ->where('dialog.fields.3.value', $user->actorId())
            ->where('dialog.fields.4.value', 'none'));
    }
}
