<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RequestProblemHelp;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\RequestKey;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Contracts\ProblemHandoff;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;
use Domain\Problems\Support\ProblemHelp;
use Generator;

/**
 * Opens the owner's pair inbox with the chosen agent, hands the problem off, sends its note and links the problem to
 * that message in one transaction, so a refusal anywhere leaves nothing behind. A retry of the handoff, or a second tab
 * acting on the same version, gets the conversation it already went to.
 */
// ----------[ Resolver Scopes ]----------

#[Scoped(Problem::class, [
    new IdScope(new EntryValue('command.problem.id')),
])]

// ----------[ Attributes ]----------

#[AtomicChildren('The note and its problem link commit with the handoff.')]
final readonly class RequestProblemHelpHandler extends ProblemCommandHandler
{
    /**
     * @param  ProblemResolver<Problem>  $problem
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private ProblemResolver $problem,

        // ----------[ Dependencies ]----------

        private ProblemHelp $help,
        private ProblemHandoff $handoff,
        private RequestKey $keys,

    ) {}

    /**
     * @return Generator<int, OpenInboxCommand|SendMessageCommand|LinkRecordsCommand, mixed, string>
     */
    public function handle(RequestProblemHelpCommand $command): Generator
    {
        $this->handoff->assertAvailable();
        $key = $this->keys->requireFor(RequestProblemHelpCommand::class);
        $problem = $this->problem->resolve();
        $handedTo = $problem->handoffInboxFor($key, $command->problem->version);

        if ($handedTo !== null) {
            return $this->handoff->authorizedUrl($handedTo);
        }

        return yield from $this->handOff($command, $problem, $key);
    }

    /** @return Generator<int, OpenInboxCommand|SendMessageCommand|LinkRecordsCommand, mixed, string> */
    private function handOff(RequestProblemHelpCommand $command, Problem $problem, string $key): Generator
    {
        $problem->assertCurrent($command->problem->version);
        $recipient = $this->help->recipient($command->recipient);
        $inboxId = (yield from Child::run(new OpenInboxCommand([$command->dispatchedBy(), $recipient->actor])))->get();
        $problem->handOff($recipient->actor, $inboxId, $key);
        $text = $this->help->text($problem, $command->note);
        $messageId = (yield from Child::run(new SendMessageCommand($inboxId, $text)))->get();

        yield new LinkRecordsCommand(
            new RecordIdentity(Problem::linkType(), $problem->id),
            new RecordIdentity(Message::linkType(), $messageId),
        );

        return $this->handoff->authorizedUrl($inboxId);
    }
}
