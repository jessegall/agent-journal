<?php

declare(strict_types=1);

namespace App\Shell;

use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Data\ShellRequestShown;

/**
 * A held command request of the current project as a call and a tool show it: its line, state, steps and next
 * step, with its proposals and readers.
 *
 * @deprecated
 */
final readonly class ShellRequestView
{
    public function show(string $requestId): ShellRequestShown
    {
        $request = ShellRequestResolver::one($requestId)->resolve();

        $request->loadMissing(['ruleProposals', 'readerRevisions.proofs']);

        return ShellRequestShown::ofRequest($request);
    }
}
