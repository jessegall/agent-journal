<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RequestProblemHelp;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\RequestKey;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Contracts\ProblemHandoff;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Records\Dtos\RecordPair;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Data\ProblemHelpAddress;
use Domain\Problems\Dtos\ProblemRecipient;
use Domain\Problems\Exceptions\ProblemRefused;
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
    use InteractsWithBus;

    /**
     * @param  ProblemResolver<Problem>  $problem
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('problem.id'), Lock]
        private ProblemResolver $problem,

        #[Bind('recipient.actorId')]
        private AgentResolver $agent,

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
        $key = $this->handoffKey();

        $problem = $this->problem->resolve();

        $handedTo = $problem->handoffInboxFor($key, $command->problem->version);

        if ($handedTo !== null) {
            return $this->addressOf($handedTo);
        }

        $recipient = $this->handoffRecipient($command, $problem);

        $inbox = yield from $this->childResult(new OpenInboxCommand([$command->actor(), $recipient->actor]));

        $text = $this->recordHandoff($problem, $command, $recipient, $inbox->id, $key);

        $message = yield from $this->childResult(new SendMessageCommand($inbox->id, $text));
        yield new LinkRecordsCommand(new RecordPair(
            new RecordIdentity(Problem::linkType(), $problem->id),
            $message,
        ));

        return $this->addressOf($inbox->id);
    }

    private function handoffKey(): string
    {
        $this->handoff->assertAvailable();

        return $this->keys->requireFor(RequestProblemHelpCommand::class);
    }

    private function addressOf(string $inboxId): ProblemHelpAddress
    {
        $url = $this->handoff->urlOf($inboxId);

        return ProblemHelpAddress::at($url);
    }

    private function handoffRecipient(RequestProblemHelpCommand $command, Problem $problem): ProblemRecipient
    {
        $problem->assertCurrent($command->problem->version);
        $agent = $this->agent->resolve();

        if ($agent->isRetired()) {
            throw ProblemRefused::recipientUnavailable();
        }

        return new ProblemRecipient(ActorReference::forAgent($agent->id), $command->recipient->expectedSessionId);
    }

    private function recordHandoff(
        Problem $problem,
        RequestProblemHelpCommand $command,
        ProblemRecipient $recipient,
        string $inboxId,
        string $key,
    ): string {
        $problem->handOff($recipient->actor, $inboxId, $key);

        return $this->help->text($problem->asResource(), $command->note);
    }
}
