<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Dtos\VerifiedOutput;
use App\Processes\Models\ResultReceipt;
use App\Resolvers\Processes\OutputAssessmentResolver;
use App\Resolvers\Processes\ResultReceiptResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Writes a result receipt only after reading the stored assessment and its run again through the validator, and
 * supersedes the segment's earlier receipt.
 */
final readonly class ReceiptPublisher
{
    /**
     * @param  ResultReceiptResolver<ResultReceipt>  $receipt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private OutputAssessmentResolver $assessment,

        #[Locked]
        private ResultReceiptResolver $receipt,

        // ----------[ Dependencies ]----------

        private EvidenceValidator $validator,

    ) {}

    public function publish(VerifiedOutput $verified): ResultReceipt
    {
        $stored = $this->assessment->one($verified->result->id)->resolve();
        $checked = $this->validator->verify($stored);

        $earlier = $this->receipt->currentForSegment($checked->segment->id)->optional()->resolve();
        $receipt = ResultReceipt::create($checked, $this->exitPolicyDigest($checked));
        $earlier->forAll(static fn (ResultReceipt $superseded) => $superseded->supersedeBy($receipt));

        return $receipt;
    }

    private function exitPolicyDigest(VerifiedOutput $verified): string
    {
        $contracts = $verified->declaration->payload->contracts;
        $exits = $contracts === [] ? [] : $contracts[0]->exits;

        return hash('sha256', json_encode($exits, JSON_THROW_ON_ERROR));
    }
}
