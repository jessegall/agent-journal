<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Navigation\Contracts\RecordMenuBuilder;
use App\Http\Pages\ReaderPage\ReaderPage;
use Domain\Documents\Contracts\Documents\DocumentSource;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Http\Layouts\Documents\DocumentShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Data\RecordHeaderData;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The document the page's address names: its number, revision, title, abstract, actions and tabs.
 */
#[Scoped]
final class DocumentHeaderDataResolver extends RecordHeaderDataResolver
{
    public function __construct(
        ChildPageRegistry $children,
        private readonly DocumentPageRequest $request,
        private readonly DocumentSource $documents,
        private readonly RecordMenuBuilder $menus,
    ) {
        parent::__construct($children);
    }

    protected function resolveValue(): RecordHeaderData
    {
        $number = $this->request->targetNumber();
        $document = $this->documents->show($number);
        $actions = $this->menus->onRecord(DocumentsDomain::DOCUMENT_ACTIONS, (string) $number);
        $page = ReaderPage::forRecord($document->title, $document->abstract);
        $tabs = $this->tabsOf(DocumentShowPageLayout::class, 'document', $number);

        return new RecordHeaderData(
            $document->number,
            $document->attention,
            $page,
            $tabs,
            $document->revision,
            $actions,
        );
    }
}
