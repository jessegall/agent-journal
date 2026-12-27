<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Domain\Projects\Exceptions\FolderKeyRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectTransfer;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A request of a linked machine's script, carrying its folder's key as the bearer value.
 */
#[Scoped]
class LinkedFolderRequest extends ProjectRequest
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

    /**
     * The transfer of the project linked by this request's folder key.
     */
    public function transfer(string $id): ProjectTransfer
    {
        $project = $this->project();

        try {
            return $project->getTransfer($id);
        } catch (ModelNotFoundException $missing) {
            throw new NotFoundHttpException(previous: $missing);
        }
    }
}
