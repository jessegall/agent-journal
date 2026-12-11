<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Actors\KeyedActor;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsStore;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * A request of the journal command in a linked folder, carrying the folder's key as its bearer value.
 */
class TerminalRequest extends FormRequest
{
    /**
     * The project whose linked folder holds the key; refused when no linked folder holds it.
     */
    public function project(): Project
    {
        $key = (string) $this->bearerToken();
        $project = $this->container->make(ProjectsStore::class)->findByLinkKey($key);

        return $project->getOrThrow(new UnauthorizedHttpException('Bearer'));
    }

    /**
     * The actor the request acts as: the owner of the linked project.
     */
    public function owner(): KeyedActor
    {
        return new KeyedActor($this->project()->actor_id);
    }
}
