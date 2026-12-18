<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Projects\ProjectsApi;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Domain\Projects\Resources\ProjectResource;

/**
 * A request of the journal command in a linked folder, carrying the folder's key as its bearer value.
 */
class TerminalRequest extends FormRequest
{
    /**
     * The project whose linked folder holds the key; refused when no linked folder holds it.
     */
    public function project(): ProjectResource
    {
        $key = (string) $this->bearerToken();
        $project = $this->container->make(ProjectsApi::class)->findByLinkKey($key);

        return $project->getOrThrow(new UnauthorizedHttpException('Bearer'));
    }

    /**
     * The id of the actor the request acts as: the owner of the linked project.
     */
    public function ownerId(): string
    {
        return $this->project()->actorId;
    }
}
