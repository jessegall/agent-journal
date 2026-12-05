<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RequestProblemHelp;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\RequestKey;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Contracts\HelpConversation;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Support\Data\RecordIdentity;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Models\Problem;
use Domain\Problems\Support\ProblemHelp;
use Generator;

/**
 * Opens the owner's pair inbox with the chosen agent, hands the problem off, sends its note and links the problem to
 * that message in one transaction, so a refusal anywhere leaves nothing behind. A retry of the handoff, or a second tab
 * acting on the same version, gets the conversation it already went to.
 */
#[AtomicChildren('The note and its problem link commit with the handoff.')]
final readonly class RequestProblemHelpHandler extends ProblemCommandHandler
{
    public function __construct(
        private ProblemHelp $help,
        private HelpConversation $conversation,
        private RequestKey $keys,
    ) {}

    /**
     * @return Generator<int, OpenInboxCommand|SendMessageCommand|LinkRecordsCommand, mixed, string>
     */
    public function handle(RequestProblemHelpCommand $command): Generator
    {
        $this->conversation->assertAvailable();
        $key = $this->keys->requireFor(RequestProblemHelpCommand::class);
        $problem = Problem::findLockedById($command->problem->id);
        $handedTo = $problem->handoffInboxFor($key, $command->problem->version);

        if ($handedTo !== null) {
            return $this->conversation->authorizedUrl($handedTo);
        }

        return yield from $this->openHelpConversation($command, $problem, $key);
    }

    /** @return Generator<int, OpenInboxCommand|SendMessageCommand|LinkRecordsCommand, mixed, string> */
    private function openHelpConversation(RequestProblemHelpCommand $command, Problem $problem, string $key): Generator
    {
        $problem->assertCurrent($command->problem->version);
        $recipient = $this->help->recipient($command->recipient);
        $inboxId = yield new OpenInboxCommand([$command->dispatchedBy(), $recipient->actor]);
        $problem->handOff($recipient->actor, $inboxId, $key);
        $text = $this->help->text($problem, $command->note);
        $messageId = yield new SendMessageCommand($inboxId, $text);

        yield new LinkRecordsCommand(
            new RecordIdentity(Problem::linkType(), $problem->id),
            new RecordIdentity(Message::linkType(), $messageId),
        );

        return $this->conversation->authorizedUrl($inboxId);
    }
}
