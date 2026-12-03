<?php

declare(strict_types=1);

namespace App\Shell\Data;

use App\Shell\Resources\ProposalReceipt;
use Spatie\LaravelData\Data;

/**
 * What importing a declaration file answers: one proposal receipt per declaration, in the file's order.
 */
final class ImportedProposals extends Data
{
    /**
     * @param  list<ProposalReceipt>  $receipts
     */
    public function __construct(public readonly array $receipts) {}

    /**
     * @return list<array{proposal_id: string, revision: int, state: string, missing_fields: list<string>}>
     */
    public function toArray(): array
    {
        return array_map(fn (ProposalReceipt $receipt) => $receipt->toArray(), $this->receipts);
    }
}
