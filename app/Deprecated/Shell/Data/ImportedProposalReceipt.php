<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use Spatie\LaravelData\Data;
use App\Deprecated\Shell\Data\ProposalReceipt;

/**
 * What importing a declaration file answers: one proposal receipt per declaration, in the file's order.
 *
 * @deprecated
 */
final class ImportedProposalReceipt extends Data
{
    /**
     * @param  list<ProposalReceipt>  $receipts
     */
    public function __construct(public readonly array $receipts) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function toArray(): array
    {
        return array_map(fn (ProposalReceipt $receipt) => $receipt->toArray(), $this->receipts);
    }
}
