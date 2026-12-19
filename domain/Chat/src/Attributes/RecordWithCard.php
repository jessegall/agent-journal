<?php

declare(strict_types=1);

namespace Domain\Chat\Attributes;

use App\Engine\Records\RecordReference;
use Attribute;
use Closure;
use Domain\Chat\Support\RecordCardRegistry;
use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Refuses the text of a record that is gone or has no card to show.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class RecordWithCard extends CustomValidationAttribute implements ValidationRule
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
     * Fails a record that shows no card.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $hasNoCard = RecordReference::findInText((string) $value)->filterNot(self::hasCard(...))->isDefined();

        if ($hasNoCard) {
            $fail(__('chat.dock_item_refused.gone'));
        }
    }

    /**
     * Whether the record shows a card.
     */
    private static function hasCard(RecordReference $record): bool
    {
        return Container::getInstance()->make(RecordCardRegistry::class)->cardsOf([$record]) !== [];
    }
}
