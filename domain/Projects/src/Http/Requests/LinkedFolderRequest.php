<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Domain\Projects\Exceptions\FolderKeyRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A request of a linked machine's script, carrying its folder's key as the bearer value.
 */
#[Scoped]
class LinkedFolderRequest extends FormRequest
{
    /**
     * The project whose linked folder holds the key; refused when none does.
     */
    public function project(): Project
    {
        $digest = ProjectLink::digestOf((string) $this->bearerToken());

        return Project::query()
            ->linkedByKeyDigest($digest)
            ->option()
            ->getOrThrow(FolderKeyRefused::unknown());
    }
}
