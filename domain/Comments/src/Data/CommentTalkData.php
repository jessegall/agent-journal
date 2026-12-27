<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\ReaderSectionPartData;
use Domain\Comments\Http\CommentReplyForm;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The talk a comment stands in as a section of the page of that comment.
 */
#[TypeScript]
final class CommentTalkData extends ReaderSectionPartData
{
    /**
     * @param  PageComponentData  $component
     * @param  Option<string>  $link
     * @param  string  $actionKey
     * @param  CommentPanelData  $comments
     * @param  Option<string>  $recordHref  where the words it is about stand; none for a record without a page
     */
    public function __construct(
        PageComponentData $component,
        Option $link,
        string $actionKey,
        public readonly CommentPanelData $comments,
        public readonly Option $recordHref,
    ) {
        parent::__construct($component, $link, $actionKey);
    }

    /**
     * The comments of the talk, with the address they stand at.
     *
     * @param  CommentPanelData  $comments
     * @param  Option<string>  $recordHref
     * @return self
     */
    public static function ofPanel(CommentPanelData $comments, Option $recordHref = new None()): self
    {
        return new self(
            PageComponentData::ofPage(self::class, 'components/record/CommentTalk'),
            new None(),
            DialogReferenceData::to(CommentReplyForm::class)->key,
            $comments,
            $recordHref,
        );
    }
}
