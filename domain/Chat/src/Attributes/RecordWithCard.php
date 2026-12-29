<?php

declare(strict_types=1);

namespace Domain\Chat\Attributes;

use App\Engine\Data\Attributes\TextValidationAttribute;
use App\Engine\Records\RecordReference;
use Attribute;
use Closure;
use Domain\Chat\Support\RecordCardRegistry;
use Illuminate\Container\Container;
use Override;

/**
 * Refuses the text of a record that is gone or has no card to show.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class RecordWithCard extends TextValidationAttribute
{
    /**
     * Fails a record that shows no card.
     */
    #[Override]
    protected function validateText(string $text, Closure $fail): void
    {
        $hasNoCard = RecordReference::findInText($text)->filterNot(self::hasCard(...))->isDefined();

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
