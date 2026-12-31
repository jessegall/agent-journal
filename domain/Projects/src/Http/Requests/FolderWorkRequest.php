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
class FolderWorkRequest extends FormRequest
{
    private string $foundProjectId;

    /**
     * The hash of the key the machine sent; refused when agents work in no folder with it.
     */
    public function keyDigest(): string
    {
        $digest = $this->sentDigest();

        $this->projectId();

        return $digest;
    }

    /**
     * The project of the folder the key is for, read once for a request; refused when agents work in no folder with it.
     */
    public function projectId(): string
    {
        if (! isset($this->foundProjectId)) {
            $found = Project::query()->linkedByAgentsKeyDigest($this->sentDigest())->value('id');

            $this->foundProjectId = (string) ($found ?? throw FolderKeyRefused::unknown());
        }

        return $this->foundProjectId;
    }

    /**
     * The hash of the key as sent.
     */
    private function sentDigest(): string
    {
        return ProjectLink::digestOf((string) $this->bearerToken());
    }
}
