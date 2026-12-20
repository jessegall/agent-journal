<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Attributes;

use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Instructions\Exceptions\InstructionRefused;
use Attribute;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Marks a text of instructions: at most 100 KB, with only the placeholders the journal and its domains fill.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class InstructionText extends CustomValidationAttribute implements ValidationRule
{
    /**
     * The max bytes.
     */
    private const int MAX_BYTES = 102400;

    /**
     * The rules that check the text: itself beside being text.
     *
     * @param  ValidationPath  $path
     * @return list<string|ValidationRule>
     */
    #[Override]
    public function getRules(ValidationPath $path): array
    {
        return ['string', $this];
    }

    /**
     * Fails a text larger than a piece may hold, or one with a placeholder nobody fills.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $text = (string) $value;
        $isTooLarge = strlen($text) > self::MAX_BYTES;

        if ($isTooLarge) {
            $fail(__('core.instructions.too_large'));

            return;
        }

        try {
            self::composer()->assertPlaceholdersKnown($text);
        } catch (InstructionRefused $refusal) {
            $fail($refusal->getMessage());
        }
    }

    /**
     * The composer with every placeholder; PHP makes an attribute itself, so it is not injected.
     */
    private static function composer(): InstructionComposer
    {
        return Container::getInstance()->make(InstructionComposer::class);
    }
}
