<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The reads a model that keeps the receipt of the image it ran on shares: by the image's digest and by the proof of
 * its checks.
 */
trait UsesProgramImage
{
    /**
     * Limits the rows to those that ran on one of the images.
     *
     * @param  Builder<static>  $query
     * @param  list<string>  $digests
     */
    #[Scope]
    protected function usingImages(Builder $query, array $digests): void
    {
        $query->whereIn('program_image->imageDigest', $digests);
    }

    /**
     * Limits the rows to those that ran on an image with the proof.
     *
     * @param  Builder<static>  $query
     * @param  string  $proof
     */
    #[Scope]
    protected function usingProof(Builder $query, string $proof): void
    {
        $query->where('program_image->proofDigest', $proof);
    }
}
