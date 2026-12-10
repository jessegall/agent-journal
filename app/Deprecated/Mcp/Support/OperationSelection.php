<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

/**
 * The write a caller asks about, by the request key it was sent under.
 *
 * @deprecated
 */
final readonly class OperationSelection
{
    public function __construct(public string $requestKey) {}
}
