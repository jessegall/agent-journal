<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Support\UploadSendLink;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Gives an agent the command that sends a file from its folder to a chat, so it can be shown.
 */
#[SensitiveTool]
#[Name('uploads_create')]
#[Policy(Inbox::class, Authorize::Use)]
#[UseWords('inboxes.mcp.tools.create_upload.done')]
#[Description('inboxes.mcp.tools.create_upload.description')]
final class CreateUploadTool extends JournalTool
{
    public function __construct(private readonly UploadSendLink $link, private readonly CurrentActor $current) {}

    /**
     * The line that sends the file, for an inbox the agent may write in.
     */
    public function handle(Request $request): Response
    {
        $inboxId = $request->string('inbox')->toString();
        $inbox = Inbox::findById($inboxId)->filter($this->allows(...));

        foreach ($inbox as $found) {
            return Response::text($this->link->textFor($found->id, $this->current->actor()->actorId()));
        }

        return Response::error(__('core.policy.unavailable'));
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.create_upload.inbox.description'))
                ->required(),
        ];
    }
}
