<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\PageComponentData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\ReaderTextPartData;
use App\Http\Data\TextWordsOfferData;
use Domain\Comments\Http\CommentForm;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The comments on a text as its reader shows them: over the words they are about, and in a list beside the facts.
 */
#[TypeScript]
final class TextCommentsData extends ReaderTextPartData
{
    /**
     * @param  string  $title
     * @param  int  $count
     * @param  PageComponentData  $textComponent
     * @param  PageComponentData  $listComponent
     * @param  string  $actionKey
     * @param  CommentPanelData  $comments
     * @param  list<TextWordsOfferData>  $offers  what other domains make of chosen words
     */
    public function __construct(
        string $title,
        int $count,
        PageComponentData $textComponent,
        PageComponentData $listComponent,
        string $actionKey,
        public readonly CommentPanelData $comments,
        #[DataCollectionOf(TextWordsOfferData::class)]
        public readonly array $offers,
    ) {
        parent::__construct($title, $count, $textComponent, $listComponent, $actionKey);
    }

    /**
     * The comments, with how many talks there are.
     *
     * @param  CommentPanelData  $comments
     * @param  list<TextWordsOfferData>  $offers
     * @return self
     */
    public static function ofPanel(CommentPanelData $comments, array $offers): self
    {
        return new self(
            __('comments.reader_extension.section'),
            $comments->talkCount(),
            PageComponentData::ofPage(self::class, 'components/text/TextComments'),
            PageComponentData::ofPage(self::class, 'components/text/TextCommentList'),
            DialogReferenceData::to(CommentForm::class)->key,
            $comments,
            $offers,
        );
    }
}
