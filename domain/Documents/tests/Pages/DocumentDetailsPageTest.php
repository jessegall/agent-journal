<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\Commands\TransferRecord\TransferRecordCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Http\Pages\DocumentDetailsPage;
use Domain\Documents\Models\Document;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DocumentDetailsPage::class)]
final class DocumentDetailsPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDocuments;

    public function test_the_summary_and_the_status_show_beside_the_text_and_are_saved_by_their_names(): void
    {
        $this->actor();

        $document = $this->document();
        $href = route('documents.details', $document->id);

        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('details.0.name', 'abstract')
            ->where('details.0.value', $document->abstract->get())
            ->where('details.1.name', 'status')
            ->where('details.1.value', DocumentStatus::Open->value)
            ->has('details.1.choices', count(DocumentStatus::cases()))
            ->where('details.2.pill.title', 'Shared')
            ->where('details.2.pill.actions.0.dialog.recordId', "document:{$document->id}"));

        $this->from($href)->post($page->inertiaProps('textAddress.saveHref'), ['status' => DocumentStatus::Settled->value]);

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'status' => DocumentStatus::Settled->value,
        ]);
    }

    public function test_the_details_name_who_made_the_document_also_after_it_was_handed_over_twice(): void
    {
        $this->actor();

        $document = Document::query()->findOrFail($this->document()->id);
        $maker = $document->actor_id;

        foreach ([$this->agentActor(), $this->agentActor()] as $receiver) {
            $this->dispatch(new TransferRecordCommand("document:{$document->id}", $receiver->actorId()));
        }

        $name = $this->app->make(ActorNameReader::class)->nameOf($maker);
        $details = $this->get(route('documents.details', $document->id))->inertiaProps('details');

        $this->assertNotSame($maker, $document->refresh()->actor_id);
        $this->assertSame($name, new Collection($details)->firstWhere('name', 'author')['value']);
    }
}
