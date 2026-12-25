<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Data\PageComponentData;
use App\Http\Data\TextWordsOfferData;
use Domain\Chat\ChatDomain;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the button under chosen words of a page needs to ask the writer of the book about them.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class AskOfWordsData extends TextWordsOfferData
{
    public function __construct(
        PageComponentData $component,
        public readonly AskData $ask,
        public readonly string $pageTitle,
    ) {
        parent::__construct($component);
    }

    /**
     * The offer on the page with the title.
     */
    public static function onPage(string $pageTitle, AskData $ask): self
    {
        return new self(PageComponentData::ofPage(self::class, 'components/ask/AskOfWords'), $ask, $pageTitle);
    }
}
