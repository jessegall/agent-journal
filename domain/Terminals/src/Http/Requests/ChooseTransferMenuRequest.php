<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * A choice on the menu of a transfer.
 */
#[Scoped]
final class ChooseTransferMenuRequest extends TransferMenuRequest
{
    /**
     * The row chosen in the menu.
     */
    public function button(): string
    {
        return $this->string('button')->value();
    }
}
