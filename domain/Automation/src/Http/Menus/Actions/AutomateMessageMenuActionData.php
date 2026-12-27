<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Domain\Automation\Enums\TriggerType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Opens a new automation with the words of the message the menu is bound to.
 */
#[TypeScript]
final class AutomateMessageMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'automation.automate-message';

    /**
     * @param  array{trigger: array{type: TriggerType, phrase: string, actorId?: string}}  $fields  the known fields
     * @param  string  $place  the chat, as a new automation names it
     * @param  string  $createHref  starts a draft of a new one
     */
    public function __construct(
        public readonly array $fields,
        public readonly string $place,
        public readonly string $createHref,
    ) {}
}
