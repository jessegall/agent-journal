<?php

declare(strict_types=1);

namespace Domain\Profiles\Attributes;

use App\Engine\Data\Attributes\TextValidationAttribute;
use App\Engine\Shell\Contracts\ShellLineReader;
use Attribute;
use Closure;
use Illuminate\Container\Container;
use Override;

/**
 * Checks that a line holds one command, as the journal follows each command by itself.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class UnchainedLine extends TextValidationAttribute
{
    /**
     * Fails a line with more or less than one command.
     */
    #[Override]
    protected function validateText(string $text, Closure $fail): void
    {
        if (! self::reader()->read($text)->isSingleCommand) {
            $fail(__('profiles.attributes.unchained_line.validate', ['value' => $text]));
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
