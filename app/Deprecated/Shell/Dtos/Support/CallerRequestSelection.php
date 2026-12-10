<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos\Support;

use App\Deprecated\Shell\ReceiptCaller;

/**
 * The receipt a caller asks for: the caller who wrote it, the command and the request key it was sent under.
 *
 * @deprecated
 */
final readonly class CallerRequestSelection
{
    public function __construct(
        public ReceiptCaller $caller,
        public string $command,
        public string $requestKey,
    ) {}
}
