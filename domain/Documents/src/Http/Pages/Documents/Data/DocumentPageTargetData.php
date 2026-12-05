<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Data;

use App\Http\Navigation\Layout\Data\LayoutMenuData;
use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Http\Pages\ReaderPage\ReaderPage;
use Domain\Documents\Data\DocumentFeedbackSectionData;
use Domain\Documents\Data\DocumentView;
use Domain\Documents\Data\DraftState;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The document a document page is about: the document, who edits it, its actions, who may be asked for feedback, its
 * header and the tabs it opens at.
 */
#[TypeScript]
final class DocumentPageTargetData extends Data
{
    /**
     * @param  list<ChildPageTabData>  $tabs
     */
    public function __construct(
        public readonly DocumentView $document,
        public readonly DraftState $editing,
        public readonly LayoutMenuData $actions,
        public readonly DocumentFeedbackSectionData $feedback,
        public readonly ReaderPage $page,
        #[DataCollectionOf(ChildPageTabData::class)]
        public readonly array $tabs,
    ) {}
}
