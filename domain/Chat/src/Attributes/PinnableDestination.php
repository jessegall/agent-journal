<?php

declare(strict_types=1);

namespace Domain\Chat\Attributes;

use App\Engine\Data\Attributes\TextValidationAttribute;
use Attribute;
use Closure;
use Domain\Chat\Dto\PinDestination;
use Override;

/**
 * Refuses a text that is neither a web address nor the reference of a record or message.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class PinnableDestination extends TextValidationAttribute
{
    /**
     * Fails a text a pin cannot open.
     */
    #[Override]
    protected function validateText(string $text, Closure $fail): void
    {
        $destination = new PinDestination($text);

        if (! $destination->isWebAddress() && $destination->reference()->isEmpty()) {
            $fail(__('chat.pin_refused.no_web_address'));
        }
    }
}
