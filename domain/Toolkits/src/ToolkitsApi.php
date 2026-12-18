<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Resources\ToolkitBuildResource;
use Domain\Toolkits\Resources\ToolkitEntryResource;

/**
 * The reads and writes of the Toolkits domain.
 */
final readonly class ToolkitsApi implements DomainApi
{
    /**
     * The catalogue entry, while it is not archived.
     *
     * @param  string  $id
     * @return Option<ToolkitEntryResource>
     */
    public function find(string $id): Option
    {
        return ToolkitEntry::query()
            ->available()
            ->whereKey($id)
            ->option()
            ->map(static fn (ToolkitEntry $entry): ToolkitEntryResource => $entry->asResource());
    }

    /**
     * The build that made an image, found by the digest of its attempt's proof.
     *
     * @param  string  $proofDigest
     * @return Option<ToolkitBuildResource>
     */
    public function buildOfProof(string $proofDigest): Option
    {
        return ToolkitBuild::query()
            ->withProof($proofDigest)
            ->option()
            ->map(static fn (ToolkitBuild $build): ToolkitBuildResource => $build->asResource());
    }
}
