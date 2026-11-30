<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Access\OwnerAuthorizerProvider;
use App\Actors\Contracts\CurrentActor;
use App\Projects\Values\WorkspacePlace;
use Illuminate\Foundation\Http\FormRequest;

abstract class AgentProjectRequest extends FormRequest
{
    /**
     * Admits the owner of the journal to manage the agent’s project.
     */
    public function authorize(CurrentActor $actors, OwnerAuthorizerProvider $owners): bool
    {
        if (! $actors->hasActor()) {
            return false;
        }

        $actor = $actors->actor();

        return $actor->isUser() && $owners->isOwner($actor);
    }

    /**
     * The placement revision and waiting change seen when the caller chose.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'seenRevision' => [
                'required',
                'integer',
                'min:0',
            ],
            'seenChange' => [
                'required',
                'string',
                'regex:/\A(?:none|'.WorkspacePlace::ULID_PATTERN.')\z/',
            ],
            'actor' => ['prohibited'],
        ];
    }

    /**
     * The waiting change on the reviewed placement, if there was one.
     */
    protected function seenChangeId(): string|null
    {
        $key = $this->string('seenChange')->lower()->toString();

        if ($key === 'none') {
            return null;
        }

        return $key;
    }
}
