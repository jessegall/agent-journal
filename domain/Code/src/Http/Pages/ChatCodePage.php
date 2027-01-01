<?php

declare(strict_types=1);

namespace Domain\Code\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Chat\ChatDomain;
use Domain\Code\Contracts\CodeRequest;
use Domain\Code\Data\CodeFolderData;
use Domain\Code\Data\CodePlaceData;
use Domain\Code\Http\Layouts\CodePageLayout;
use Domain\Code\Http\Requests\ChatCodeRequest;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The editor of the project the agent of a chat works in.
 */
#[TypeScript]
#[PageRequest(ChatCodeRequest::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[Route('/chats/{inbox}/code/{path?}', 'code.chat', patterns: ['path' => '.*'])]
final class ChatCodePage extends CodePageLayout
{
    #[Hidden, FromContainer(ChatCodeRequest::class)]
    public ChatCodeRequest $request;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->request->record()->label;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function codeRequest(): CodeRequest
    {
        return $this->request;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function place(): CodePlaceData
    {
        $chat = $this->chatAddress();
        $folders = $this->request->copy()->isDefined() ? $this->folders() : [];
        $shown = array_find($folders, static fn (CodeFolderData $folder): bool => $folder->isShown);
        $quoteSource = 'chat='.$this->request->recordId();

        if ($folders !== [] && ! $this->request->showsCopy()) {
            $quoteSource .= ' folder=project';
        }

        return CodePlaceData::from([
            'address' => $shown->address ?? route('code.chat', $chat),
            'backLabel' => __('code.place.back_to_chat'),
            'backHref' => route('chats.show', $this->request->recordId()),
            'quoteSource' => $quoteSource,
            'folders' => $folders,
        ]);
    }

    /**
     * What every address of this editor carries.
     *
     * @return array<string, string>
     */
    private function chatAddress(): array
    {
        $inbox = ['inbox' => $this->request->recordId()];

        if ($this->request->keepsChosenChat()) {
            return [
                ...$inbox,
                'chat' => ChatCodeRequest::CHOSEN_CHAT,
            ];
        }

        return $inbox;
    }

    /**
     * The copy the agent works in, and the project's own folder.
     *
     * @return list<CodeFolderData>
     */
    private function folders(): array
    {
        $chat = $this->chatAddress();
        $isShown = $this->request->showsCopy();
        $folders = [];

        foreach ($this->request->worker() as $worker) {
            $label = __('code.place.copy_of', ['agent' => $worker->agent->name]);
            $address = route('code.chat', $chat);

            $folders[] = new CodeFolderData($label, $address, $isShown);
        }

        foreach ($this->request->project() as $project) {
            $address = route('code.chat', [
                ...$chat,
                'folder' => ChatCodeRequest::PROJECT_FOLDER,
            ]);

            $folders[] = new CodeFolderData($project->name, $address, ! $isShown);
        }

        return $folders;
    }
}
