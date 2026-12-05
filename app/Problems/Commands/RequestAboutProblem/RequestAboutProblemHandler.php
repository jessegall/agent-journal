<?php

declare(strict_types=1);

namespace App\Problems\Commands\RequestAboutProblem;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\RequestKey;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Problems\Contracts\ProblemConversation;
use App\Problems\Models\Problem;
use App\Problems\Problem\ProblemHelp;
use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Support\Data\RecordIdentity;
use Generator;

/**
 * Opens the owner's pair inbox with the chosen agent, hands the problem off, sends its note and links the problem to
 * that message in one transaction, so a refusal anywhere leaves nothing behind. A retry of the handoff, or a second tab
 * acting on the same version, gets the conversation it already went to.
 */
#[AtomicChildren('The note and its problem link commit with the handoff.')]
final readonly class RequestAboutProblemHandler implements CommandHandler
{
    public function __construct(
        private ProblemHelp $help,
        private ProblemConversation $conversation,
        private RequestKey $keys,
    ) {}

    /**
     * @return Generator<int, OpenInboxCommand|SendMessageCommand|LinkRecordsCommand, mixed, string>
     */
    public function handle(RequestAboutProblemCommand $command): Generator
    {
        $this->conversation->assertAvailable();
        $key = $this->keys->requireFor(RequestAboutProblemCommand::class);
        $problem = Problem::findLockedById($command->problem->id);
        $handedTo = $problem->handoffInboxFor($key, $command->problem->version);

        if ($handedTo !== null) {
            return $this->conversation->authorizedUrl($handedTo);
        }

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
