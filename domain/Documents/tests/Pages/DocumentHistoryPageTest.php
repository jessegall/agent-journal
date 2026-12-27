<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use Domain\Documents\Http\Pages\DocumentHistoryPage;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DocumentHistoryPage::class)]
final class DocumentHistoryPageTest extends EngineTestCase
{
    use SeedsDocuments;

    public function test_the_newest_version_stands_first_and_each_older_one_opens_its_own_text(): void
    {
        $this->actor();

        $document = $this->document();

        $this->writeLater($document, 'Second text.');

        $this->get(route('documents.history', $document->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', 'history')
            ->where('panel.closeHref', route('documents.show', $document->id))
            ->has('versions', 2)
            ->where('versions.0.isShown', true)
            ->where('versions.0.detail', __('core.editor.now'))
            ->where('versions.1.detail', __('core.editor.first'))
            ->where('versions.1.href', route('documents.revision', [
                'document' => $document->id,
                'revision' => 1,
            ])));
    }
}
