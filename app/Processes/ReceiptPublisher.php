<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Dtos\VerifiedOutput;
use App\Processes\Models\ResultReceipt;

/**
 * Writes a result receipt only after reading the stored assessment and its run again through the validator, and
 * supersedes the segment's earlier receipt.
 */
final readonly class ReceiptPublisher
{
    public function __construct(private EvidenceValidator $validator) {}

    public function publish(VerifiedOutput $verified): ResultReceipt
    {
        $stored = $verified->segment->getOutputAssessment($verified->result->id);
        $checked = $this->validator->verify($stored);

        $currentReceipt = $checked->run->currentReceiptOf($checked->segment->id);
        $exitPolicyDigest = $this->exitPolicyDigest($checked);
        $receipt = $checked->run->createResultReceipt($checked, $exitPolicyDigest);
        $currentReceipt->forAll(static fn (ResultReceipt $superseded) => $superseded->supersedeBy($receipt));

        return $receipt;
    }

    private function exitPolicyDigest(VerifiedOutput $verified): string
    {
        $contracts = $verified->declaration->payload->contracts;
        $exits = $contracts === [] ? [] : $contracts[0]->exits;

        return hash('sha256', json_encode($exits, JSON_THROW_ON_ERROR));
    }
}
