<?php

declare(strict_types=1);

namespace App\Http\Requests\Problems;

use App\Problems\Commands\AskAboutProblem\AskAboutProblemCommand;
use App\Problems\Values\ProblemHelpRecipient;
use App\Problems\Values\ProblemVersion;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A handoff: the problem and version the owner saw, an existing agent with the session it showed, and an optional
 * note.
 */
final class AskAboutProblemRequest extends FormRequest
{
    /**
     * The longest note a handoff carries.
     */
    public const int NOTE_MAXIMUM = 4000;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'id' => [
                'required',
                'ulid',
            ],
            'version' => [
                'required',
                'integer',
                'min:1',
            ],
            'expectedSessionId' => [
                'nullable',
                'ulid',
            ],
            'actorId' => [
                'required',
                'ulid',
            ],
            'note' => [
                'sometimes',
                'nullable',
                'string',
                'max:'.self::NOTE_MAXIMUM,
            ],
        ];
    }

    public function command(): AskAboutProblemCommand
    {
        return new AskAboutProblemCommand(
            new ProblemVersion($this->string('id')->lower()->toString(), $this->integer('version')),
            $this->recipient(),
            $this->string('note')->toString(),
        );
    }

    private function recipient(): ProblemHelpRecipient
    {
        $session = $this->string('expectedSessionId')->lower()->toString();

        return new ProblemHelpRecipient($this->string('actorId')->lower()->toString(), $session === '' ? null : $session);
    }
}
