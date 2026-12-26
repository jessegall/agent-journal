<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Domain\Core\Agents\Data\SendMessagesData;
use Domain\Core\Agents\Support\BulkMessageSender;
use Domain\Core\Inboxes\Attributes\WritesMessage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Sends one message to several agents, each by a command of its own, so one refusal undoes none of the others.
 */
#[WritesMessage]
#[Name('messages_create_many')]
#[UseWords('agents.mcp.tools.send_messages.done')]
#[Description('agents.mcp.tools.send_messages.description')]
final class CreateManyMessagesTool extends JournalTool
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'body' => $schema->string()->description(__('agents.mcp.tools.send_messages.body.description'))->required(),
            'to' => $schema->array()
                ->items($schema->string())
                ->description(__('agents.mcp.tools.send_messages.to.description')),
            'subagents' => $schema->boolean()->description(
                __('agents.mcp.tools.send_messages.started_agents.description'),
            ),
            'requestsAnswer' => $schema->boolean()->description(
                __('agents.mcp.tools.send_messages.requests_answer.description'),
            ),
            'requestKey' => $schema->string()->description(
                __('agents.mcp.tools.send_messages.request_key.description'),
            ),
        ];
    }

    /**
     * Sends the message, and says who got it and who did not; or why nobody did.
     */
    public function handle(Request $request, BulkMessageSender $messages): Response
    {
        try {
            $sent = $messages->send(SendMessagesData::from($request));
        } catch (DomainRefusal $refusal) {
            return Response::error($refusal->messageForAgent());
        }

        return Response::json($sent);
    }
}
