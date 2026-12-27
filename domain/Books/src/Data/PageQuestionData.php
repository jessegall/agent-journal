<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Data\TextWordsOfferData;
use Domain\Chat\ChatDomain;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The button under chosen words of a page: it quotes them in the chat with the writer of the book.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class PageQuestionData extends TextWordsOfferData
{
    public function __construct(
        PageComponentData $component,
        public readonly WriterChatData $writerChat,
        public readonly string $pageTitle,
    ) {
        parent::__construct($component);
    }

    /**
     * The offer on the page with the title.
     */
    public static function onPage(string $pageTitle, WriterChatData $writerChat): self
    {
        return new self(PageComponentData::ofPage(self::class, 'components/ask/AskOfWords'), $writerChat, $pageTitle);
    }
}
