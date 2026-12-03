<?php

declare(strict_types=1);

namespace App\Access\Repositories;

use App\Access\Contracts\OperationRepository as OperationResolverContract;
use App\Access\Exceptions\OperationUnavailable;
use App\Shell\Models\CommandReceipt;
use App\Support\ReceiptedWrite;

/**
 * The caller's receipts, read through the receipt model's caller scope; a key used for two commands reads the latest.
 */
final readonly class OperationRepository implements OperationResolverContract
{
    public function operation(string $requestKey): ReceiptedWrite
    {
        $receipt = CommandReceipt::query()->withContractMajor(CommandReceipt::CONTRACT_MAJOR)
            ->withRequestKey($requestKey)
            ->newestCreatedFirst()
            ->firstOr(
                OperationUnavailable::throwing()->for($requestKey),
            );

        return $receipt->toOperation;
    }
}
