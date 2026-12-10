<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Contracts;

/**
 * An enum that names each of its cases for users, used as the option labels of an enum setting.
 *
 * @deprecated
 */
interface ChoiceLabel
{
    /**
     * The words the user sees for this choice.
     */
    public function label(): string;
}
