<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Data\PageComponentData;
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
     * @param  string  $panelHref  the chat with its automations beside it
     * @param  list<string>  $actions  the keys of what an automation can do
     * @param  list<ChatAutomationSpeakerData>  $speakers  whose words one can wait for
     */
    public function __construct(
        PageComponentData $component,
        public readonly string $place,
        public readonly string $panelHref,
        public readonly array $actions,
        #[DataCollectionOf(ChatAutomationSpeakerData::class)]
        public readonly array $speakers,
    ) {
        parent::__construct($component);
    }

    /**
     * The offer in one chat.
     *
     * @param  string  $place
     * @param  string  $panelHref
     * @param  list<string>  $actions
     * @param  list<ChatAutomationSpeakerData>  $speakers
     * @return self
     */
    public static function in(string $place, string $panelHref, array $actions, array $speakers): self
    {
        return new self(
            PageComponentData::ofPage(self::class, self::COMPONENT),
            $place,
            $panelHref,
            $actions,
            $speakers,
        );
    }
}
