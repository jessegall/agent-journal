<?php

declare(strict_types=1);

namespace App\Shell\Dtos;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Dto;

/**
 * A shipped reader's proof manifest: the samples it was proven on, in order.
 */
final class ProofManifest extends Dto
{
    /**
     * @param  list<ProofSampleData>  $samples
     */
    public function __construct(
        #[DataCollectionOf(ProofSampleData::class)]
        public readonly array $samples,
    ) {}

    /**
     * @return list<ProofSample>
     */
    public function samples(): array
    {
        return array_map(fn (ProofSampleData $sample) => $sample->sample(), $this->samples);
    }
}
