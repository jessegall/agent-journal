<?php

declare(strict_types=1);

namespace App\Http\Requests\Problems;

use App\Problems\Commands\AskAboutProblem\AskAboutProblemCommand;
use App\Problems\Values\ProblemHelpRecipient;
use App\Problems\Values\ProblemHelpStart;
use App\Problems\Values\ProblemVersion;
use App\Values\ChosenAccount;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A handoff: the problem and version the owner saw, an existing agent with the session it showed or a new agent's
 * program, model and account, and an optional note.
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
                'prohibited_with:driver',
            ],
            'actorId' => [
                'required_without:driver',
                'prohibits:driver,model,accountId,accountRevision',
                'ulid',
            ],
            'driver' => [
                'required_without:actorId',
                'string',
                'max:32',
            ],
            'model' => [
                'required_with:driver',
                'string',
                'max:100',
            ],
            'accountId' => [
                'required_with:accountRevision',
                'ulid',
            ],
            'accountRevision' => [
                'required_with:accountId',
                'integer',
                'min:0',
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
            $this->filled('actorId') ? $this->recipient() : $this->start(),
            $this->string('note')->toString(),
        );
    }

    private function recipient(): ProblemHelpRecipient
    {
        $session = $this->string('expectedSessionId')->lower()->toString();

        return new ProblemHelpRecipient($this->string('actorId')->lower()->toString(), $session === '' ? null : $session);
    }

    private function start(): ProblemHelpStart
    {
        $account = $this->filled('accountId')
            ? new ChosenAccount($this->string('accountId')->lower()->toString(), $this->integer('accountRevision'))
            : null;

        return new ProblemHelpStart($this->string('driver')->toString(), $this->string('model')->toString(), $account);
    }
}
