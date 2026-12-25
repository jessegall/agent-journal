<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Http\Pages\DocumentDetailsPage;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(DocumentDetailsPage::class)]
final class DocumentDetailsPageTest extends EngineTestCase
{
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

        $this->from($href)->post($page->inertiaProps('text.saveHref'), ['status' => DocumentStatus::Settled->value]);

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'status' => DocumentStatus::Settled->value,
        ]);
    }
}
