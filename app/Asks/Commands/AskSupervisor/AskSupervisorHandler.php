<?php

declare(strict_types=1);

namespace App\Asks\Commands\AskSupervisor;

use App\Asks\AskOpener;
use App\Asks\AskTypeRegistry;
use App\Asks\Commands\RouteAsk\RouteAskCommand;
use App\Asks\Enums\AskOriginType;
use App\Asks\Exceptions\AskRefused;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Models\Asks\Ask;
use App\Models\Asks\AskRequester;
use App\States\Contracts\Work\AgentFocusStore;
use App\Values\AskReference;
use Generator;

#[AtomicChildren('The ask is routed in the transaction that records it.')]
final readonly class AskSupervisorHandler implements CommandHandler
{
    private const int OPEN_LIMIT = 5;

    public function __construct(
        private AgentFocusStore $focuses,
        private AskTypeRegistry $types,
        private AskOpener $opening,
    ) {}

    /**
     * @return Generator<int, RouteAskCommand, mixed, AskReference>
     */
    public function handle(AskSupervisorCommand $command): Generator
    {
        $requester = $command->dispatchedBy();
        $body = trim($command->body);
        AskRefused::assertValidSubmission($body, $command->submissionKey);
        AskRequester::create($requester);

        $type = $this->types->get($command->typeKey());
        $retained = Ask::findSubmission($requester, $command->submissionKey);

        if ($retained->isDefined()) {
            return $retained->get()->replay($type->key(), $body);
        }

        if (Ask::resolveOpenSubmissions($requester) >= self::OPEN_LIMIT) {
            throw AskRefused::openLimit(self::OPEN_LIMIT);
        }

        $work = $this->focuses->focusOf($requester)->getOrElse(null);

        $ask = $this->opening->open(
            $requester,
            $type,
            $command->submissionKey,
            $body,
            $work,
            AskOriginType::Supervisor,
        );

        yield new RouteAskCommand($ask->reference, 0);

        return $ask->reference;
    }
}
