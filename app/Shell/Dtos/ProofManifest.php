<?php

declare(strict_types=1);

namespace App\Shell\Dtos;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Dto;

/**
 * A shipped reader's proof manifest: the samples it was proven on, in order.
 *
 * @deprecated
 */
final class ProofManifest extends Dto
{
    /**
     * @param  list<ListedProofSample>  $samples
     */
    public function __construct(
        #[DataCollectionOf(ListedProofSample::class)]
        public readonly array $samples,
    ) {}

    /**
     * @return list<ProofSample>
     */
    public function samples(): array
    {
        return array_map(fn (ListedProofSample $sample) => $sample->sample(), $this->samples);
    }
}
