<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\ReaderSectionPartData;
use Domain\Comments\Http\CommentForm;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The comments on a record as a section of its reader.
 */
#[TypeScript]
final class RecordCommentsData extends ReaderSectionPartData
{
    /**
     * @param  PageComponentData  $component
     * @param  Option<string>  $link
     * @param  string  $actionKey
     * @param  CommentPanelData  $comments
     */
    public function __construct(
        PageComponentData $component,
        Option $link,
        string $actionKey,
        public readonly CommentPanelData $comments,
    ) {
        parent::__construct($component, $link, $actionKey);
    }

    /**
     * The comments, with how many open talks there are in the line under the title.
     */
    public static function ofPanel(CommentPanelData $comments): self
    {
        $count = $comments->talkCount();

        return new self(
            PageComponentData::ofPage(self::class, 'components/record/RecordComments'),
            Option::when($count > 0, static fn (): string => trans_choice('comments.section.link', $count)),
            DialogReferenceData::to(CommentForm::class)->key,
            $comments,
        );
    }
}
