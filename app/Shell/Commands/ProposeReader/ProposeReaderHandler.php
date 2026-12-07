<?php

declare(strict_types=1);

namespace App\Shell\Commands\ProposeReader;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ReaderRevision;
use App\Records\Enums\RecordRole;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Exceptions\ReaderDefinitionInvalid;
use App\Shell\Exceptions\ReaderProposalRefused;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * Writes a draft reader revision for the request's declaration revision, after checking the definition against the
 * output contract that revision declares.
 */
final readonly class ProposeReaderHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('shellRequestId'), Lock, Load('project')]
        private ShellRequestResolver $request,

    ) {}

    /**
     * @throws ReaderProposalRefused
     * @throws ReaderDefinitionInvalid
     */
    public function handle(ProposeReaderCommand $command): ReaderRevision
    {
        $actor = $command->actor();

        $request = $this->request->resolve();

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
        return ! ($contracts === []);
    }

    /** @param  array<array-key, mixed>  $contracts */
    private function needsSummaryRole(
        array $contracts,
        \App\Shell\Commands\ProposeReader\ProposeReaderCommand $command,
    ): bool
    {
        return $contracts[0]->output->isSummaryRequired() && ! $command->definition->hasRole(RecordRole::Summary);
    }
}
