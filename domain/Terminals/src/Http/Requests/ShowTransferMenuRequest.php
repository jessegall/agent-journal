<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * A request to open the menu of a transfer.
 */
#[Scoped]
final class ShowTransferMenuRequest extends TransferMenuRequest {}
