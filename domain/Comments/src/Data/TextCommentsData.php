<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageComponentData;
use App\Http\Data\ReaderTextPartData;
use Domain\Comments\Http\CommentForm;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The comments on a text as its reader shows them: over the words they are about, and in a list beside the facts.
 */
#[TypeScript]
final class TextCommentsData extends ReaderTextPartData
{
    public function __construct(
        string $title,
        int $count,
        PageComponentData $textComponent,
        PageComponentData $listComponent,
        string $actionKey,
        public readonly CommentPanelData $comments,
    ) {
        parent::__construct($title, $count, $textComponent, $listComponent, $actionKey);
    }

    /**
     * The comments, with how many talks there are.
     */
    public static function ofPanel(CommentPanelData $comments): self
    {
        return new self(
            __('comments.reader_extension.section'),
            $comments->talkCount(),
            PageComponentData::ofPage(self::class, 'components/text/TextComments'),
            PageComponentData::ofPage(self::class, 'components/text/TextCommentList'),
            DialogReferenceData::to(CommentForm::class)->key,
            $comments,
        );
    }
}
