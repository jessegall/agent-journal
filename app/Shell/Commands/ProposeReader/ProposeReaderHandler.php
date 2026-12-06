<?php

declare(strict_types=1);

namespace App\Shell\Commands\ProposeReader;

use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ReaderRevision;
use App\Processes\ProcessAdministration;
use App\Records\Enums\RecordRole;
use App\Resolvers\Shell\RuleProposalRevisionResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Exceptions\ReaderDefinitionInvalid;
use App\Shell\Exceptions\ReaderProposalRefused;
use App\Shell\Models\RuleProposalRevision;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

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

        #[Locked]
        private ShellRequestResolver $request,

        #[Resolver]
        private RuleProposalRevisionResolver $revision,

        // ----------[ Dependencies ]----------

        private ProcessAdministration $administration,

    ) {}

    /**
     * @throws ReaderProposalRefused
     * @throws ReaderDefinitionInvalid
     */
    public function handle(ProposeReaderCommand $command): string
    {
        $actor = $command->dispatchedBy();
        $request = $this->request->withIdAndProject($command->shellRequestId)->one()->resolve();

        $this->assertCanPropose($request, $actor);

        $declaration = $this->declarationWithContract($request, $command->declarationRevision);
        $contracts = $declaration->payload->contracts;

        if ($contracts[0]->output->isSummaryRequired() && ! $command->definition->hasRole(RecordRole::Summary)) {
            throw ReaderDefinitionInvalid::summaryMissing();
        }

        $label = $contracts[0]->output->label();

        return ReaderRevision::create($request, $declaration->revision, $label, $command->definition, $actor)->getKey();
    }

    private function assertCanPropose(ShellRequest $request, ActorReference $actor): void
    {
        if (! $request->acceptsProposalFrom($actor, $this->administration->isGrantedToCaller())) {
            throw ReaderProposalRefused::notTheRequester($request->id);
        }

        if (! $request->status->isOpen()) {
            throw ReaderProposalRefused::closed($request->id);
        }
    }

    private function declarationWithContract(ShellRequest $request, int $revision): RuleProposalRevision
    {
        $missing = ReaderProposalRefused::declarationMissing($request->id, $revision);
        $declaration = $this->revision->replying($request, $revision)->refusing($missing)->one()->resolve();

        $contracts = $declaration->payload->contracts;

        if ($contracts === []) {
            throw ReaderProposalRefused::noContract($request->id, $revision);
        }

        return $declaration;
    }
}
