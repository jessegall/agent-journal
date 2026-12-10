<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Contracts\Refusals;

use App\Deprecated\Bus\Contracts\CommandRefusal;

/**
 * A refusal a form shows beside one of its fields, in a sentence for whoever sent it.
 *
 * @deprecated
 */
interface FieldRefusal extends CommandRefusal
{
    /**
     * The form field the refusal is shown beside.
     */
    public function field(): string;

    /**
     * The sentence the form shows.
     */
    public function fieldError(): string;
}
