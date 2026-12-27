<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Http\Contracts\SenderSource;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Illuminate\Http\Request;
use Override;

/**
 * Knows the machine of a linked folder, and one whose agents work in a folder, by the key it was given.
 */
final readonly class LinkedFolderSender implements SenderSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function knows(Request $request, string $address): bool
    {
        $digest = ProjectLink::digestOf((string) $request->bearerToken());

        return Project::query()->linkedByKeyDigest($digest)->exists()
            || Project::query()->linkedByAgentsKeyDigest($digest)->exists();
    }
}
