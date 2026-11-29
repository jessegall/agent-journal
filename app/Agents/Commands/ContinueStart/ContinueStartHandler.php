<?php

declare(strict_types=1);

namespace App\Agents\Commands\ContinueStart;

use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Enums\ConversationModeType;
use App\Bus\Contracts\CommandHandler;
use App\Exceptions\StartRefused;
use App\Models\Agents\AgentSession;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Sessions\Enums\StartOriginType;
use App\Sessions\StartReceipt;
use App\Values\StartRequest;
use Generator;
use Symfony\Component\Uid\Ulid;

/**
 * Builds the successor's start from the session it continues: the same agent, driver, model and parent, the policy
 * frozen with the old session, and a request id made from the old session's id, so a repeated or concurrent Continue
 * finds the start already made. The start itself picks the account chosen now.
 */
final readonly class ContinueStartHandler implements CommandHandler
{
    public function __construct(
        private SessionPolicyReader $policies,
    ) {}

    /**
     * @return Generator<int, StartAgentCommand, StartReceipt, StartReceipt>
     */
    public function handle(ContinueStartCommand $command): Generator
    {
        $predecessor = AgentSession::query()
            ->whereKey($command->sessionId)
            ->ofAgent($command->agentId)
            ->first();

        if ($predecessor === null) {
            throw StartRefused::withoutPredecessor($command->sessionId);
        }

        return yield new StartAgentCommand(new StartRequest(
            self::successorRequestId($predecessor),
            $predecessor->agent_id,
            $predecessor->selection,
            StartOriginType::MainStart,
            null,
            $predecessor->id,
            ConversationModeType::New,
            $predecessor->parent_session_id,
            $this->policies->policyFor($predecessor->id),
            driverType: DriverType::ofJournalStart(),
        ));
    }

    /**
     * The successor's request id: a ULID made from the predecessor's id, the same for every Continue of it.
     */
    private static function successorRequestId(AgentSession $predecessor): string
    {
        $bytes = substr(hash('sha256', 'continue '.$predecessor->id, true), 0, 16);

        return strtolower(Ulid::fromBinary($bytes)->toBase32());
    }
}
