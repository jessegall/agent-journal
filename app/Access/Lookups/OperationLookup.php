<?php

declare(strict_types=1);

namespace App\Access\Lookups;

use App\Access\Contracts\OperationLookup as OperationResolverContract;
use App\Access\Exceptions\OperationUnavailable;
use App\CommandRules\Models\CommandReceipt;
use App\Support\ReceiptedWrite;

/**
 * The caller's receipts, read through the receipt model's caller scope; a key used for two commands reads the latest.
 */
final readonly class OperationLookup implements OperationResolverContract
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
