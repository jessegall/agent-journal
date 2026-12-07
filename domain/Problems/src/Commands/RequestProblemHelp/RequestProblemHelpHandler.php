<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RequestProblemHelp;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Bus\Contracts\RequestKey;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Contracts\ProblemHandoff;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Data\ProblemHelpAddress;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;
use Domain\Problems\Support\ProblemHelp;
use Generator;

/**
 * Opens the owner's pair inbox with the chosen agent, hands the problem off, sends its note and links the problem to
 * that message in one transaction, so a refusal anywhere leaves nothing behind. A retry of the handoff, or a second tab
 * acting on the same version, gets the conversation it already went to.
 */
#[Atomic]
final readonly class RequestProblemHelpHandler extends ProblemCommandHandler
{
    /**
     * @param  ProblemResolver<Problem>  $problem
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('problem.id'), Lock]
        private ProblemResolver $problem,

        // ----------[ Dependencies ]----------

        private ProblemHelp $help,
        private ProblemHandoff $handoff,
        private RequestKey $keys,

    ) {}

    /**
     * @return Generator<int, OpenInboxCommand|SendMessageCommand|LinkRecordsCommand, mixed, ProblemHelpAddress>
     */
    public function handle(RequestProblemHelpCommand $command): Generator
    {
        $this->handoff->assertAvailable();

        $key = $this->keys->requireFor(RequestProblemHelpCommand::class);

        $problem = $this->problem->resolve();

        $handedTo = $problem->handoffInboxFor($key, $command->problem->version);

        if ($handedTo !== null) {
            $url = $this->handoff->authorizedUrl($handedTo);

            return ProblemHelpAddress::from(['url' => $url]);
        }

        return yield from $this->handOff($command, $problem, $key);
    }

    /** @return Generator<int, OpenInboxCommand|SendMessageCommand|LinkRecordsCommand, mixed, ProblemHelpAddress> */
    private function handOff(RequestProblemHelpCommand $command, Problem $problem, string $key): Generator
    {
        $problem->assertCurrent($command->problem->version);
        $recipient = $this->help->recipient($command->recipient);

        $inbox = yield from Child::result(new OpenInboxCommand([$command->actor(), $recipient->actor]));

        $inboxId = $inbox->id;

        $problem->handOff($recipient->actor, $inboxId, $key);
        $text = $this->help->text($problem, $command->note);

        $message = yield from Child::result(new SendMessageCommand($inboxId, $text));
        yield new LinkRecordsCommand(
            new RecordIdentity(Problem::linkType(), $problem->id),
            $message,
        );

        $url = $this->handoff->authorizedUrl($inboxId);

        return ProblemHelpAddress::from(['url' => $url]);
    }
}
