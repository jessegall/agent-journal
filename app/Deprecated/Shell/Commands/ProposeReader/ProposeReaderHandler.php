<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ProposeReader;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Models\ReaderRevision;
use App\Deprecated\Records\Enums\RecordRole;
use App\Deprecated\Resolvers\Shell\ShellRequestResolver;
use App\Deprecated\Shell\Exceptions\ReaderDefinitionInvalid;
use App\Deprecated\Shell\Exceptions\ReaderProposalRefused;
use App\Deprecated\Shell\Models\RuleProposalRevision;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Shell\Commands\ProposeReader\ProposeReaderCommand;

/**
 * Writes a draft reader revision for the request's declaration revision, after checking the definition against the
 * output contract that revision declares.
 *
 * @deprecated
 */
final readonly class ProposeReaderHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('project')]
        private ShellRequestResolver $request,

    ) {}

    /**
     * @throws ReaderProposalRefused
     * @throws ReaderDefinitionInvalid
     */
    public function handle(ProposeReaderCommand $command): ReaderRevision
    {
        $actor = $command->actor();

        $request = $this->request->byId($command->shellRequestId)->resolve();

        $this->assertOpen($request);

        $declaration = $this->declarationWithContract($request, $command->declarationRevision);
        $contracts = $declaration->payload->contracts;

        $definition = $command->definition;

        if ($this->needsSummaryRole($contracts, $command)) {
            throw ReaderDefinitionInvalid::summaryMissing();
        }

        $label = $contracts[0]->output->label();

        return $request->createReaderRevision($declaration->revision, $label, $definition, $actor);
    }

    private function assertOpen(ShellRequest $request): void
    {
        if (! $request->status->isOpen()) {
            throw ReaderProposalRefused::closed($request->id);
        }
    }

    private function declarationWithContract(ShellRequest $request, int $revision): RuleProposalRevision
    {
        $requestId = $request->id;
        $missing = ReaderProposalRefused::declarationMissing($requestId, $revision);
        $declaration = $request->proposalRevisionReplying($revision)->getOrThrow($missing);

        $contracts = $declaration->payload->contracts;

        if (! $this->hasContracts($contracts)) {
            throw ReaderProposalRefused::noContract($requestId, $revision);
        }

        return $declaration;
    }

    /** @phpstan-assert-if-true !array{} $contracts */
    private function hasContracts(mixed $contracts): bool
    {
        return $contracts !== [];
    }

    /** @param  array<array-key, mixed>  $contracts */
    private function needsSummaryRole(
        array $contracts,
        ProposeReaderCommand $command,
    ): bool {
        return $contracts[0]->output->isSummaryRequired() && ! $command->definition->hasRole(RecordRole::Summary);
    }
}
