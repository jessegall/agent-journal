<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Menus\Actions;

use App\Engine\Options\Option;
use App\Http\Menus\Actions\MenuActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Opens a new automation with the words of the message the menu is bound to.
 */
#[TypeScript]
final class AutomateMessageMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'automation.automate-message';

    /**
     * @param  string  $phrase
     * @param  Option<string>  $speakerId  who said the words; none for someone who is not in the chat any more
     * @param  string  $place  the chat, as a new automation names it
     * @param  string  $panelHref  the chat with its automations beside it
     */
    public function __construct(
        public readonly string $phrase,
        public readonly Option $speakerId,
        public readonly string $place,
        public readonly string $panelHref,
    ) {}
}
