<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommandDispatcher;
use App\Http\Requests\Sharing\ReadShareRequest;
use App\Http\Resolvers\Sharing\ReadPermitResolver;
use App\Http\Responses\Sharing\SharedPageResponder;
use App\Http\Sharing\ShareReadLimiter;
use App\Sharing\Commands\ReadShare\ReadShareCommand;
use Illuminate\Http\Response;

/**
 * The share bridge: turns the token into a permit within the read limits, acts as the system for exactly the one
 * read command, and renders the page only after the read committed; its route clears the permits. No gateway
 * has a proven source-address header yet, so forwarded addresses are ignored.
 */
final readonly class ReadShareController
{
    #[DispatchesCommand(ReadShareCommand::class)]
    public function __invoke(
        ReadShareRequest $request,
        ReadPermitResolver $permit,
        ShareReadLimiter $limits,
        JournalCommandDispatcher $dispatchers,
        SharedPageResponder $responses,
    ): Response {
        $issued = $permit->resolve();
        $limits->admitRead($issued->shareId);

        $read = new ReadShareCommand(
            $issued->reference,
            $request->sharePath(),
            $request->cursor(),
            $request->wantsHeadOnly(),
        );

        $page = $dispatchers->runAsJournal(CommandEntry::ShareGateway, 'share read', $read)->get();

        return $responses->page($page);
    }
}
