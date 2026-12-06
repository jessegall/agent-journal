<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Revision\Resolvers;

use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ReaderPage\ReaderPage;
use App\Http\Pages\Resolver;
use Domain\Documents\Data\RevisionView;
use Illuminate\Container\Attributes\Scoped;

/**
 * The reader header of a saved revision: its title and abstract, and a way to the current text when the revision is
 * historical.
 *
 * @extends Resolver<ReaderPage>
 */
#[Scoped]
final class ReaderPageResolver extends Resolver
{
    public function __construct(private readonly RevisionResolver $revision) {}

    protected function resolveValue(): ReaderPage
    {
        $revision = $this->revision->resolve();
        $actions = $this->currentTextActions($revision);

        return ReaderPage::from([
            'title' => $revision->title,
            'subtitle' => $revision->abstract,
            'actions' => ['secondary' => $actions],
        ]);
    }

    /**
     * @return list<PageActionData>
     */
    private function currentTextActions(RevisionView $revision): array
    {
        if (! $revision->isHistorical) {
            return [];
        }

        $url = route('documents.document', $revision->documentNumber, false);

        return [PageActionData::visit('Current text', $url)];
    }
}
