<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Attributes;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\Enums\HookType;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Enums\Icon;
use Attribute;

/**
 * Names a trigger: the saved key, what it listens to, and the words and icon a user chooses it by.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TriggeredOn
{
    /**
     * @param  string  $key  stable and never translated, such as message.word
     * @param  class-string<BusMessage>|HookType  $source  the event or command it listens to, or a hook
     * @param  string  $label  a key of a language file
     * @param  Icon  $icon
     * @param  class-string<TriggerConditionData>  $condition  what a saved choice of it holds
     * @param  string  $group  a key of a language file for the group it is offered in
     */
    public function __construct(
        public string $key,
        public string|HookType $source,
        public string $label,
        public Icon $icon,
        public string $condition,
        public string $group = 'core.triggers.groups.other',
    ) {}
}
