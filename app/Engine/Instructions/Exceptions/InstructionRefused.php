<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Throwable;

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

    /**
     * An import of an instruction file that may not reach the text, named by its chain of imports.
     *
     * @param  list<string>  $chain
     * @param  string  $reason
     * @param  Option<Throwable>  $cause
     * @return self
     */
    public static function importRefused(array $chain, string $reason, Option $cause = new None()): self
    {
        return new self('instructions.import_refused', __('core.instructions.import_refused', [
            'chain' => implode(' → ', $chain),
            'reason' => $reason,
        ]), new None(), $cause);
    }
}
