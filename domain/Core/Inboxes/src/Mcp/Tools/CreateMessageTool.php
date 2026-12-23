<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Contracts\AnsweredMessageSource;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\SharedInboxResolver;
use Domain\Core\Inboxes\Support\InboxPreparer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('messages_create')]
#[UseWords('inboxes.mcp.tools.create_message.done')]
#[Description('inboxes.mcp.tools.create_message.description')]
final class CreateMessageTool extends CommandTool
{
    protected string $command = CreateMessageCommand::class;

    public function __construct(
        private readonly SharedInboxResolver $inboxes,
        private readonly Journal $journal,
        private readonly CurrentActor $current,
        private readonly InboxPreparer $preparer,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'to' => $schema->string()
                ->description(__('inboxes.mcp.tools.create_message.to.description'))
                ->required(),
            'body' => $schema->string()
                ->description(__('inboxes.mcp.tools.create_message.body.description'))
                ->required(),
            'repliesToMessage' => $schema->string()->description(
                __('inboxes.mcp.tools.create_message.replies_to_message.description'),
            ),
            'requestsAnswer' => $schema->boolean()->description(
                __('inboxes.mcp.tools.create_message.requests_answer.description'),
            ),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        CreateMessageData::from($request);

        $inboxId = $this->inboxes->inboxIdOf($request->string('to')->toString());

        $this->preparer->prepare($inboxId);

        $arguments = [
            ...$request->all(),
            'inbox' => $inboxId,
        ];

        if ($request->filled('repliesToMessage')) {
            return parent::commandFor(new Request($arguments));
        }

        foreach ($this->answeredIn($inboxId) as $messageId) {
            $arguments['repliesToMessage'] = $messageId;
        }

        return parent::commandFor(new Request($arguments));
    }

    /**
     * The message the writer answers in the inbox without naming it, such as a subagent its brief.
     *
     * @param  string  $inboxId
     * @return Option<string>
     */
    private function answeredIn(string $inboxId): Option
    {
        $writerId = $this->current->actor()->actorId();

        foreach ($this->journal->extensions()->implementing(AnsweredMessageSource::class)->make() as $source) {
            foreach ($source->answeredBy($inboxId, $writerId) as $messageId) {
                return new Some($messageId);
            }
        }

        return new None();
    }
}
