<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Bus\Attributes\Dispatches;
use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommands;
use App\Http\Requests\Sharing\ReadShareRequest;
use App\Http\Resolvers\Sharing\ReadPermitResolver;
use App\Http\Responses\Sharing\SharedPageResponses;
use App\Sharing\Commands\ReadShare\ReadShareCommand;
use App\Sharing\Support\ReadPermits;
use App\Sharing\Support\ShareReadLimits;
use Illuminate\Http\Response;

/**
 * The public bridge: turns the token into a permit within the read limits, acts as the system for exactly the one
 * read command, clears the permits however it ends, and renders the page only after the read committed. No gateway
 * has a proven source-address header yet, so forwarded addresses are ignored.
 */
final readonly class ReadShareController
{
    #[Dispatches(ReadShareCommand::class)]
    public function __invoke(
        ReadShareRequest $request,
        ReadPermitResolver $permit,
        ReadPermits $permits,
        ShareReadLimits $limits,
        JournalCommands $dispatchers,
        SharedPageResponses $responses,
    ): Response {
        try {
            $issued = $permit->resolve();
            $limits->admitRead($issued->shareId);

            $read = new ReadShareCommand(
                $issued->reference,
                $request->sharePath(),
                $request->cursor(),
                $request->wantsHeadOnly(),
            );

            $page = $dispatchers->runAsJournal(CommandEntry::ShareGateway, 'share read', $read);
        } finally {
            $permits->clear();
        }

        return $responses->page($page);
    }
}
