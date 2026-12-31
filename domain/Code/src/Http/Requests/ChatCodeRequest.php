<?php

declare(strict_types=1);

namespace Domain\Code\Http\Requests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Requests\Concerns\ChecksChatInput;
use Domain\Code\Contracts\CodeRequest;
use Domain\Code\Http\Requests\Concerns\AsksForFiles;
use Domain\Code\Support\ChatProjectReader;
use Domain\Code\Support\ChatWorker;
use Domain\Projects\Contracts\ProjectFileReader;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Dto\FilesPlace;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Override;

/**
 * The request of the editor of a chat, which only somebody who may see the chat opens.
 */
#[Scoped]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatCodeRequest extends ChatRequest implements ChecksChatInput, CodeRequest
{
    use AsksForFiles;

    /**
     * The value of the address that asks for the project's own folder in place of the copy.
     */
    public const string PROJECT_FOLDER = 'project';

    /**
     * The value of the address that asks for the chat chosen in the editor in place of the one it was opened from.
     */
    public const string CHOSEN_CHAT = 'chosen';

    /**
     * The agent of the chat that works in a project; none while none does. A chat the viewer may not see is not found.
     *
     * @return Option<ChatWorker>
     */
    public function worker(): Option
    {
        return once(fn (): Option => $this->makeApi(ChatProjectReader::class)->workerIn($this->record()->id));
    }

    /**
     * The copy that agent works in; none while it works in the project's own folder.
     *
     * @return Option<FilesPlace>
     */
    public function copy(): Option
    {
        return once(fn (): Option => $this->worker()->flatMap(
            fn (ChatWorker $worker): Option => $this->makeApi(ProjectFileReader::class)
                ->copyOf($worker->projectId, $worker->agent->actorId),
        ));
    }

    /**
     * Whether the copy is shown, which is what a chat opens on.
     */
    public function showsCopy(): bool
    {
        return $this->copy()->isDefined() && $this->optionalString('folder')->isEmpty();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function project(): Option
    {
        return once(fn (): Option => $this->worker()->flatMap(
            fn (ChatWorker $worker): Option => $this->makeApi(ProjectsApi::class)->findById($worker->projectId),
        ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openedFromChat(): Option
    {
        if ($this->keepsChosenChat()) {
            return new None();
        }

        return new Some($this->record()->id);
    }

    /**
     * Whether another chat was chosen in this editor.
     */
    public function keepsChosenChat(): bool
    {
        return $this->optionalString('chat')->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filesPlace(): Option
    {
        if ($this->showsCopy()) {
            return $this->copy();
        }

        $files = $this->makeApi(ProjectFileReader::class);

        return $this->worker()->map(static fn (ChatWorker $worker): FilesPlace => $files->folderOf($worker->projectId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            ...$this->pathRules(),
            'folder' => [Rule::in([self::PROJECT_FOLDER])],
            'chat' => [Rule::in([self::CHOSEN_CHAT])],
        ];
    }
}
