<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Files\FileSizeLimit;
use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Closure;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\FirstMessageData;
use Domain\Chat\Http\Requests\Concerns\RefusesLargeFiles;
use Domain\Chat\Support\ProjectChoiceReader;
use Illuminate\Container\Attributes\Scoped;

/**
 * A new chat: its name, the project it works in, and the account, model and effort its agent runs on.
 */
#[Scoped]
final class CreateChatRequest extends ChatRequest
{
    use ParsesOptionalInput;
    use RefusesLargeFiles;

    /**
     * The rules the new chat's choices follow.
     *
     * @return array<string, list<string|Closure>>
     */
    public function rules(): array
    {
        return [
            'body' => ['required_without:files', 'nullable', 'string', 'max:20000'],
            'files' => ['array', 'max:10'],
            'files.*' => ['file', FileSizeLimit::MAX_RULE],
            'label' => ['nullable', 'string', 'max:120'],
            'account' => ['required', 'string'],
            'model' => ['required', 'string', 'max:64'],
            'effort' => ['required', 'string', 'max:16'],
            'folder' => ['nullable', 'string', 'max:32'],
            'project' => ['nullable', 'string', ...$this->projectRules()],
            'machine' => ['nullable', 'string', 'max:60'],
            'linkedFolder' => ['nullable', 'string', 'max:26'],
            'isRepositoryOpened' => ['boolean'],
            'requestKey' => ['nullable', 'string', 'max:120'],
            'choices' => ['array'],
            'choices.*' => ['nullable', 'string'],
        ];
    }

    /**
     * The new chat's name, which its first message gives when none is sent, and the model and effort its agent runs on.
     */
    public function chat(): CreateChatData
    {
        return CreateChatData::new(
            $this->optionalString('label')->getOrElse(__('chat.unnamed')),
            $this->string('model')->toString(),
            $this->string('effort')->toString(),
            $this->optionalString('folder'),
            isRepositoryOpened: $this->boolean('isRepositoryOpened', true),
        );
    }

    /**
     * The first message, which the chat starts with.
     */
    public function message(): FirstMessageData
    {
        return FirstMessageData::from([
            'body' => $this->string('body')->toString(),
            'files' => array_values($this->file('files', [])),
        ]);
    }

    /**
     * The account the new chat's agent runs on.
     */
    public function accountId(): string
    {
        return $this->string('account')->toString();
    }

    /**
     * The project the new chat's agent works in; none for a chat without one.
     *
     * @return Option<string>
     */
    public function project(): Option
    {
        return $this->optionalString('project');
    }

    /**
     * The machine selected for the new conversation.
     *
     * @return Option<string>
     */
    public function machine(): Option
    {
        return $this->optionalString('machine');
    }

    /**
     * The folder on a machine of the user selected for the new conversation.
     *
     * @return Option<string>
     */
    public function linkedFolder(): Option
    {
        return $this->optionalString('linkedFolder');
    }

    /**
     * The key the form sends each time for the same chat.
     *
     * @return Option<string>
     */
    public function requestKey(): Option
    {
        return $this->optionalString('requestKey');
    }

    /**
     * What was chosen for the new chat's agent, by the key of the choice; one that was left empty is not in it.
     *
     * @return array<string, string>
     */
    public function choices(): array
    {
        return array_filter($this->array('choices'), filled(...));
    }

    /**
     * A folder on the user's own machine says which project it is, which is checked as the chat starts.
     *
     * @return list<Closure>
     */
    private function projectRules(): array
    {
        if ($this->linkedFolder()->isDefined()) {
            return [];
        }

        return [$this->offeredProject(...)];
    }

    /**
     * Refuses a project or a folder of it the actor cannot choose, reading that one project only.
     */
    private function offeredProject(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->isOffered($value)) {
            $fail(__('validation.in', ['attribute' => $attribute]));
        }
    }

    /**
     * Whether the user can choose the project, in the folder given.
     */
    private function isOffered(mixed $value): bool
    {
        return is_string($value) && $this->container->make(ProjectChoiceReader::class)->offers(
            $value,
            $this->optionalString('folder'),
        );
    }
}
