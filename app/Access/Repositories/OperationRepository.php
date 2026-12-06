<?php

declare(strict_types=1);

namespace App\Access\Repositories;

use App\Access\Contracts\OperationRepository as OperationResolverContract;
use App\Access\Exceptions\OperationUnavailable;
use App\Resolvers\Shell\ShellReceiptResolver;
use App\Support\RecordedWrite;

/**
 * The caller's receipts, read through the receipt model's caller scope; a key used for two commands reads the latest.
 */
final readonly class OperationRepository implements OperationResolverContract
{
    public function operation(string $requestKey): RecordedWrite
    {
        $unavailable = OperationUnavailable::for($requestKey);
        $receipt = ShellReceiptResolver::currentWithRequestKey($requestKey)->refusing($unavailable)->one()->resolve();

        return $receipt->toOperation;
    }
}
