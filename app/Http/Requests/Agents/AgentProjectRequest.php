<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Access\OwnerAuthorizerProvider;
use App\Actors\Contracts\CurrentActor;
use App\Projects\Values\WorkspacePlace;
use Illuminate\Foundation\Http\FormRequest;

abstract class AgentProjectRequest extends FormRequest
{
    public function authorize(CurrentActor $actors, OwnerAuthorizerProvider $owners): bool
    {
        if (! $actors->hasActor()) {
            return false;
        }

        $actor = $actors->actor();

        return $actor->isUser() && $owners->isOwner($actor);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'seenRevision' => ['required', 'integer', 'min:0'],
            'seenChange' => ['required', 'string', 'regex:/\A(?:none|'.WorkspacePlace::ULID_PATTERN.')\z/'],
            'actor' => ['prohibited'],
        ];
    }

    protected function seenChangeId(): string|null
    {
        $key = $this->string('seenChange')->lower()->toString();

        return $key === 'none' ? null : $key;
    }
}
