<?php

declare(strict_types=1);

namespace App\Shell;

use App\Processes\Models\ReaderRevision;
use App\Resolvers\Processes\ReaderRevisionResolver;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Data\ShellRequestShown;
use App\Shell\Models\RuleProposal;
use App\Support\Resolver\Attributes\Resolver;

/**
 * A held command request of the current project as a call and a tool show it: its line, state, steps and next
 * step, with its proposals and readers.
 */
final readonly class ShellRequestViews
{
    public function __construct(
        #[Resolver]
        private ShellRequestResolver $shellRequestResolver,
        #[Resolver]
        private RuleProposalResolver $ruleProposalResolver,
        #[Resolver]
        private ReaderRevisionResolver $readerRevisionResolver,
    ) {}

    public function show(string $requestId): ShellRequestShown
    {
        $request = $this->shellRequestResolver->oneById($requestId)->resolve();

        $next = $request->nextStep;
        $proposals = $this->ruleProposalResolver->forShellRequestUpTo($request->id, 50)->many()->resolve();
        $readers = $this->readerRevisionResolver->forShellRequest($request->id, 50)->many()->resolve();

        return ShellRequestShown::from([
            'requestId' => $request->id,
            'operation' => $request->operation,
            'line' => $request->source_excerpt,
            'state' => $request->status->value,
            'steps' => $next->steps,
            'next' => $next->command,
            'proposals' => $proposals->map(fn (RuleProposal $proposal) => [
                'proposal_id' => $proposal->id,
                'state' => $proposal->status->value,
                'revision' => $proposal->current_revision,
            ])->all(),
            'readers' => $readers->map(fn (ReaderRevision $reader) => [
                'reader_revision_id' => $reader->id,
                'declaration_revision' => $reader->declaration_revision,
                'proven' => $reader->isProven(),
            ])->all(),
        ]);
    }
}
