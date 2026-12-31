<?php

declare(strict_types=1);

namespace App\Http\Examples\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change comes from an example, where nothing is saved.
 */
final class ExampleRefused extends DomainRefusal
{
    /**
     * The refusal of a change made from an example or on a made-up record.
     */
    public static function change(): self
    {
        return new self('example.nothing_saved', __('core.http.examples.close_first'));
    }
}
