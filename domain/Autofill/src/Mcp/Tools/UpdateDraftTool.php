<?php

declare(strict_types=1);

namespace Domain\Autofill\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Autofill\Commands\FillDraft\FillDraftCommand;
use Domain\Autofill\Data\FillDraftData;
use Domain\Autofill\Exceptions\DraftRefused;
use Domain\Autofill\Models\Draft;
use Domain\Core\Agents\CurrentInbox;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Fills the form you were asked to fill in this chat.')]
final class UpdateDraftTool extends CommandTool
{
    protected string $name = 'drafts_update';

    protected string $command = FillDraftCommand::class;

    public function __construct(private readonly CurrentInbox $inbox) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'draft' => $schema->string()->description('The id of the form, as the request names it.')->required(),
            'values' => $schema->object()
                ->description('The text of each field, by the name of the field. Leave out a field you know nothing for.')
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
        $inboxId = $this->inbox->id()->getOrElse('');
        $waiting = Draft::query()->waitingInChat($inboxId)->whereKey($draftId)->option();
        $draft = $waiting->getOrThrow(DraftRefused::notWaitingHere());

        return new FillDraftCommand($draft->id, FillDraftData::from($request));
    }
}
