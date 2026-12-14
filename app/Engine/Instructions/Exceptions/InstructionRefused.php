<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Instructions that cannot be put together, such as one with a placeholder nobody fills.
 */
final class InstructionRefused extends DomainRefusal
{
    /**
     * A placeholder no domain and no part of the journal fills.
     *
     * @param  string  $key
     * @param  list<string>  $known
     * @return self
     */
    public static function unknownPlaceholder(string $key, array $known): self
    {
        return new self('instructions.unknown_placeholder', __('core.instructions.unknown_placeholder', [
            'key' => $key,
            'known' => implode(', ', $known),
        ]));
    }
}
