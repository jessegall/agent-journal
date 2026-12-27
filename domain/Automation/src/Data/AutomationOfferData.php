<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\Support\SentenceReader;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\WordsOfferData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the button beside words in a chat needs to make an automation of them.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class AutomationOfferData extends WordsOfferData
{
    /**
     * The component that draws the button.
     */
    private const string COMPONENT = 'components/chat/AutomationOffer';

    /**
     * @param  PageComponentData  $component
     * @param  string  $place  the chat, as a new automation names it
     * @param  string  $createHref  starts a draft of a new one
     * @param  list<string>  $openings  the words a sentence starts with that can ask for one
     * @param  int  $phraseLimit  the most characters of words one can wait for
     * @param  list<ChatAutomationSpeakerData>  $speakers  whose words one can wait for
     */
    public function __construct(
        PageComponentData $component,
        public readonly string $place,
        public readonly string $createHref,
        public readonly array $openings,
        public readonly int $phraseLimit,
        #[DataCollectionOf(ChatAutomationSpeakerData::class)]
        public readonly array $speakers,
    ) {
        parent::__construct($component);
    }

    /**
     * The offer in one chat.
     *
     * @param  string  $place
     * @param  string  $createHref
     * @param  list<ChatAutomationSpeakerData>  $speakers
     * @return self
     */
    public static function in(string $place, string $createHref, array $speakers): self
    {
        return new self(
            PageComponentData::ofPage(self::class, self::COMPONENT),
            $place,
            $createHref,
            SentenceReader::OPENINGS,
            SaidTriggerData::PHRASE_LIMIT,
            $speakers,
        );
    }
}
