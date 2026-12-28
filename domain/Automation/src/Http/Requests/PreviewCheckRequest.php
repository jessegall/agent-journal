<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserActorType;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Support\PlaceAccessRegistry;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A signed-in person's request to try an unsaved command in a writable home.
 */
#[Scoped]
final class PreviewCheckRequest extends FormRequest
{
    /**
     * The browser's identifier for matching the result to the request that started it.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return ['trial' => 'required|uuid'];
    }

    /**
     * A preview may run only for a person who can write where the automation would stand.
     */
    public function authorize(CurrentActor $current, UserActorType $users, PlaceAccessRegistry $places): bool
    {
        $actor = $current->actor();
        $place = RecordReference::findInText($this->string('place')->toString());

        return $users->includes($actor) && $place->filter($places->mayWrite($actor, ?))->isDefined();
    }

    /**
     * A preview uses the same validation as the stored trigger.
     */
    public function trigger(): CheckTriggerData
    {
        return CheckTriggerData::validateAndCreate([
            ...$this->only(['target', 'command']),
            'type' => TriggerType::Check->value,
        ]);
    }
}
