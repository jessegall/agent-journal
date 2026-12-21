<?php

declare(strict_types=1);

namespace Domain\Chat\Attributes;

use Attribute;
use Closure;
use Domain\Chat\Dto\PinDestination;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Refuses a text that is neither a web address nor the reference of a record or message.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class PinnableDestination extends CustomValidationAttribute implements ValidationRule
{
    /**
     * The attribute itself, which is the rule.
     */
    #[Override]
    public function getRules(ValidationPath $path): ValidationRule
    {
        return $this;
    }

    /**
     * Fails a text a pin cannot open.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $destination = new PinDestination((string) $value);

        if (! $destination->isWebAddress() && $destination->reference()->isEmpty()) {
            $fail(__('chat.pin_refused.no_web_address'));
        }
    }
}
