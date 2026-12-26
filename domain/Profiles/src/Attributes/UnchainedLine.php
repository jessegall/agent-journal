<?php

declare(strict_types=1);

namespace Domain\Profiles\Attributes;

use App\Engine\Shell\Contracts\ShellLineReader;
use Attribute;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Checks that a line holds one command, as the journal follows each command by itself.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class UnchainedLine extends CustomValidationAttribute implements ValidationRule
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
     * Fails a line with more or less than one command.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::reader()->read((string) $value)->isSingleCommand) {
            $fail(__('profiles.attributes.unchained_line.validate', ['value' => $value]));
        }
    }

    /**
     * The reader of shell lines; PHP makes an attribute itself, so it is not injected.
     */
    private static function reader(): ShellLineReader
    {
        return Container::getInstance()->make(ShellLineReader::class);
    }
}
