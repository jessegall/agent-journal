<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when the files of a version are asked for without a yes that still holds.
 */
final class ExtensionYesRefused extends DomainRefusal
{
    /**
     * The refusal of a version with no yes, one older than an hour or one already used.
     */
    public static function noOpenYes(): self
    {
        return new self('extensions.no_open_yes', __('core.engine.extensions.yes_refused.no_open_yes'));
    }

    /**
     * The refusal of a version that does not fit the journal.
     */
    public static function doesNotFit(): self
    {
        return new self('extensions.does_not_fit', __('core.engine.extensions.yes_refused.does_not_fit'));
    }
}
