<?php

declare(strict_types=1);

namespace Domain\Terminals\Exceptions;

use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Thrown when a choice on the start screen cannot be taken: what the screen was made from changed, or the option is not
 * offered.
 */
final class StartChoiceRefused
{
    /**
     * The refusal of a choice made on a screen whose programs, accounts, models or efforts changed since.
     */
    public static function changed(): ConflictHttpException
    {
        return new ConflictHttpException(__('terminals.menus.choice.changed'));
    }

    /**
     * The refusal of an option the row does not offer, on the row's field.
     */
    public static function notOffered(string $item): ValidationException
    {
        return ValidationException::withMessages(["values.{$item}" => __('terminals.menus.choice.not_offered')]);
    }
}
