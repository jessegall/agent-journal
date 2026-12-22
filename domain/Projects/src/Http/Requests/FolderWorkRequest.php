<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Domain\Projects\Exceptions\FolderKeyRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A request about the work of agents in a folder on a machine, carrying the agents' key as the bearer value.
 */
#[Scoped]
final class FolderWorkRequest extends FormRequest
{
    /**
     * The hash of the key the machine sent; refused when agents work in no folder with it.
     */
    public function keyDigest(): string
    {
        $digest = ProjectLink::digestOf((string) $this->bearerToken());

        if (! Project::query()->linkedByAgentsKeyDigest($digest)->exists()) {
            throw FolderKeyRefused::unknown();
        }

        return $digest;
    }
}
