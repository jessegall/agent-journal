<?php

declare(strict_types=1);

namespace App\Shell;

use App\Processes\Models\ReaderRevision;
use App\Shell\Data\ShellRequestShown;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\ShellRequest;

/**
 * A held command request of the current project as a call and a tool show it: its line, state, steps and next
 * step, with its proposals and readers.
 */
final readonly class ShellRequestViews
{
    public function show(string $requestId): ShellRequestShown
    {
        $request = ShellRequest::query()
            ->whereKey($requestId)
            ->firstOrFail();

        $next = $request->nextStep;
        $proposals = RuleProposal::query()->ofShellRequest($request->id)->limit(50)->get();
        $readers = ReaderRevision::query()->ofShellRequest($request->id)->limit(50)->get();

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
