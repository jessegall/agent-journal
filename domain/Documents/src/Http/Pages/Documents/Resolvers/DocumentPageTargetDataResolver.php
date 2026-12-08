<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Navigation\Contracts\RecordMenuBuilder;
use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Http\Pages\PageDataResolver;
use App\Http\Pages\ReaderPage\ReaderPage;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Contracts\Drafts\DraftRepository;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Http\Layouts\Documents\DocumentShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Data\DocumentPageTargetData;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Domain\Documents\Http\Support\DocumentFeedbackOffer;
use Illuminate\Container\Attributes\Scoped;

/**
 * The document the page's address names, with who edits it, its actions, its feedback offer and its tabs.
 *
 * @extends PageDataResolver<DocumentPageTargetData>
 */
#[Scoped]
final class DocumentPageTargetDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ChildPageRegistry $children,
        private readonly DocumentPageRequest $request,
        private readonly DocumentRepository $documents,
        private readonly DraftRepository $drafts,
        private readonly RecordMenuBuilder $menus,
        private readonly DocumentFeedbackOffer $feedback,
    ) {}

    protected function resolveValue(): DocumentPageTargetData
    {
        $number = $this->request->targetNumber();
        $document = $this->documents->show($number);
        $editing = $this->drafts->stateOf($number);
        $actions = $this->menus->onRecord(DocumentsDomain::DOCUMENT_ACTIONS, (string) $number);
        $feedback = $this->feedback->of($number);
        $page = ReaderPage::forRecord($document->title, $document->abstract);
        $tabs = $this->tabsFor($number);

        return new DocumentPageTargetData($document, $editing, $actions, $feedback, $page, $tabs);
    }

    /**
     * @return list<ChildPageTabData>
     */
    private function tabsFor(int $number): array
    {
        $routeValues = ['document' => $number];

        return $this->children->tabsOf(DocumentShowPageLayout::class, $routeValues, (string) $number);
    }
}
