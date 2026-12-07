<?php

declare(strict_types=1);

namespace App\Sharing\Support;

use Illuminate\Support\Collection;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayEndpoint;
use App\Bus\Contracts\Command;
use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommandDispatcher;
use App\Bus\Transaction;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\ClaimGatewayOperation\ClaimGatewayOperationCommand;
use App\Sharing\Commands\ExpireShares\ExpireSharesCommand;
use App\Sharing\Commands\PruneShareAudit\PruneShareAuditCommand;
use App\Sharing\Commands\RecordGatewayHealth\RecordGatewayHealthCommand;
use App\Sharing\Commands\RecordGatewayOutcome\RecordGatewayOutcomeCommand;
use App\Sharing\Commands\ReopenSharedGateways\ReopenSharedGatewaysCommand;
use App\Sharing\Contracts\ShareGateway;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\GatewayOutcome;
use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Exceptions\GatewayOpenFailed;
use App\Sharing\Exceptions\GatewayRunStale;
use App\Sharing\Exceptions\SupervisorInsideTransaction;
use App\Sharing\Support\Gateways\GatewayEndpoint;
use App\Sharing\Support\Gateways\GatewayOperation;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Support\Str;
use PhpOption\Option;
use Psr\Log\LoggerInterface;

/**
 * One run of the sharing supervisor, in three committed steps per gateway operation: it claims the operation on the
 * bus, opens or closes the gateway outside every transaction, and records the outcome on the bus. A new run takes the
 * gateways over and reopens each configuration that serves a live share.
 */
final class SharingSupervisor
{
    public readonly string $runId;

    public function __construct(

        // ----------[ Resolvers ]----------


        // ----------[ Dependencies ]----------

        private readonly JournalCommandDispatcher $dispatchers,
        private readonly ShareGatewayRegistry $gateways,
        private readonly LoggerInterface $log,
        private readonly Transaction $transaction,

    ) {
        $this->runId = Str::ulid()->toBase32();
    }

    /**
     * Takes the gateways over for this run and requests an open of every configuration that serves a live share;
     * answers how many it requested.
     */
    public function begin(): int
    {
        return $this->asSystem(new ReopenSharedGatewaysCommand($this->runId))->get();
    }

    /**
     * Carries out one waiting gateway operation; answers whether there was one.
     *
     * @throws GatewayRunStale when a newer run holds the gateways
     */
    public function work(): bool
    {
        $this->assertNoTransaction();
        $claimed = $this->asSystem(new ClaimGatewayOperationCommand($this->runId));

        if ($claimed->isEmpty()) {
            return false;
        }

        $this->carryOut($claimed->get());

        return true;
    }

    /**
     * Carries the claimed operation out on its gateway and records the outcome; a lost lease closes the endpoint.
     *
     * @throws GatewayRunStale when a newer run holds the gateways
     */
    private function carryOut(ClaimedGatewayOperation $claim): void
    {
        $endpoint = GatewayEndpoint::forOperation($claim->operation);
        $gateway = $this->gateways->forOperation($claim->operation);

        $outcome = $this->outcome($claim, $gateway, $endpoint);

        try {
            $this->asSystem(RecordGatewayOutcomeCommand::of($claim->operation, $outcome));
        } catch (GatewayLeaseRefused|GatewayRunStale $lost) {
            $gateway->close($endpoint);

            throw $lost;
        }
    }

    /**
     * Asks every endpoint this run opened whether it answers, and records each answer.
     */
    public function checkHealth(): void
    {
        foreach ($this->openEndpoints() as $endpoint) {
            $this->assertNoTransaction();
            $healthy = $this->gateways->healthOf($endpoint)->isHealthy();

            $this->asSystem(
                new RecordGatewayHealthCommand(
                    $this->runId,
                    $endpoint->share_gateway_configuration_id,
                    $endpoint->endpoint_version,
                    $healthy,
                ),
            );
        }
    }

    /**
     * Expires every share past its deadline, a hundred at a time until none waits.
     */
    public function expire(): void
    {
        do {
            $expiry = $this->asSystem(new ExpireSharesCommand())->get();
        } while ($expiry->hasMore);
    }

    /**
     * Prunes the audit past its retention, a hundred rows at a time until none waits.
     */
    public function pruneAudit(): void
    {
        do {
            $pruning = $this->asSystem(new PruneShareAuditCommand())->get();
        } while ($pruning->hasMore);
    }

    /**
     * Stops every program this run started, when the supervisor ends.
     */
    public function stopAll(): void
    {
        $configurations = ShareGatewayConfigurationResolver::withOpenEndpointsOf($this->runId)->many()->resolve();

        foreach ($configurations as $configuration) {
            $gateway = $this->gateways->get($configuration->gateway_key);
            $configuration->openEndpointsOf($this->runId)->each(static fn (ShareGatewayEndpoint $endpoint) => $gateway->close($endpoint->toGatewayEndpoint));
        }
    }

    /**
     * Every open endpoint this run started.
     *
     * @return Collection<int, ShareGatewayEndpoint>
     */
    private function openEndpoints(): Collection
    {
        $configurations = ShareGatewayConfigurationResolver::withOpenEndpointsOf($this->runId)->many()->resolve();

        return $configurations->flatMap(fn (ShareGatewayConfiguration $configuration) => $configuration->openEndpointsOf($this->runId));
    }

    private function open(ShareGateway $gateway, GatewayOperation $operation): GatewayOutcome
    {
        try {
            $gateway->open($operation);
        } catch (GatewayOpenFailed $failure) {
            $this->log->error(
                "A share gateway did not open: {$failure->getMessage()}",
                ['operation' => $operation->operationId, 'exception' => $failure],
            );

            return GatewayOutcome::Failed;
        }

        return GatewayOutcome::Succeeded;
    }

    private function close(ShareGateway $gateway, GatewayEndpoint $endpoint): GatewayOutcome
    {
        $gateway->close($endpoint);

        return GatewayOutcome::Succeeded;
    }

    /**
     * A gateway's program runs outside every transaction, so a commit never waits on it and a retry never repeats it.
     *
     * @throws SupervisorInsideTransaction
     */
    private function assertNoTransaction(): void
    {
        if ($this->transaction->isOpen()) {
            throw SupervisorInsideTransaction::atLevel($this->transaction->depth());
        }
    }

    /**
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     */
    private function asSystem(Command $command): Option
    {
        return $this->dispatchers->runAsJournal(CommandEntry::ShareGateway, 'sharing supervisor', $command);
    }

    private function outcome(
        ClaimedGatewayOperation $claim,
        ShareGateway $gateway,
        GatewayEndpoint $endpoint,
    ): GatewayOutcome {
        if ($claim->type === GatewayOperationType::Open) {
            return $this->open(
                $gateway,
                $claim->operation,
            );
        }

        return $this->close($gateway, $endpoint);
    }
}
