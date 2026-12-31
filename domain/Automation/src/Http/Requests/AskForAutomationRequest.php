<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserActorType;
use App\Engine\Files\FileSizeLimit;
use App\Engine\Records\RecordReference;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Automation\Data\AskForAutomationData;
use Domain\Automation\Support\PlaceAccessRegistry;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

/**
 * The wish of a signed-in user for the agent of a chat they write in.
 */
#[Scoped]
final class AskForAutomationRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * Only a user who can write in the chat.
     */
    public function authorize(CurrentActor $current, UserActorType $users, PlaceAccessRegistry $places): bool
    {
        $actor = $current->actor();
        $place = $this->optionalString('place')->flatMap(RecordReference::findInText(...));

        return $users->includes($actor) && $place->filter($places->mayWrite($actor, ?))->isDefined();
    }

    /**
     * The words, which may be left out when files come with them, and the files.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'place' => ['required', 'string'],
            'body' => ['required_without:files', 'nullable', 'string'],
            'timezone' => ['required', 'timezone:all_with_bc'],
            'files' => ['array', 'max:10'],
            'files.*' => ['file', FileSizeLimit::MAX_RULE],
        ];
    }

    /**
     * The wish as it was sent.
     */
    public function wish(): AskForAutomationData
    {
        return AskForAutomationData::validateAndCreate([
            'place' => $this->string('place')->toString(),
            'body' => $this->string('body')->toString(),
            'timezone' => $this->string('timezone')->toString(),
            'files' => array_values(Arr::wrap($this->file('files'))),
        ]);
    }
}
