<?php

declare(strict_types=1);

namespace Domain\Autofill\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Autofill\Commands\UpdateDraft\UpdateDraftCommand;
use Domain\Autofill\Data\UpdateDraftData;
use Domain\Autofill\Exceptions\DraftRefused;
use Domain\Autofill\Models\Draft;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('drafts_update')]
#[Description('autofill.mcp.tools.update_draft.description')]
final class UpdateDraftTool extends CommandTool
{
    protected string $command = UpdateDraftCommand::class;

    public function __construct(private readonly CurrentInbox $inbox) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'draft' => $schema->string()
                ->description(__('autofill.mcp.tools.update_draft.draft.description'))
                ->required(),
            'values' => $schema->object()
                ->description(__('autofill.mcp.tools.update_draft.values.description'))
                ->required(),
        ];
    }

    /**
     * The command that fills the draft, which must wait in the chat the agent works in.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $draftId = $request->string('draft')->toString();
        $inboxId = $this->inbox->id()->getOrThrow(DraftRefused::notWaitingHere());
        $waiting = Draft::query()->waitingInChat($inboxId)->whereKey($draftId)->option();
        $draft = $waiting->getOrThrow(DraftRefused::notWaitingHere());

        return new UpdateDraftCommand($draft->id, UpdateDraftData::from($request));
    }

    /**
     * That the draft was filled, without what it holds.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        return [
            'id' => $result->id,
            'status' => $result->status->value,
        ];
    }
}
