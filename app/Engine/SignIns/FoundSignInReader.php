<?php

declare(strict_types=1);

namespace App\Engine\SignIns;

use App\Engine\SignIns\Contracts\OutsideService;
use App\Engine\SignIns\Contracts\SignInLine;
use App\Engine\SignIns\Dto\FoundSignIn;
use App\Engine\Updates\Contracts\UpdateFolder;

/**
 * Reads which sign-ins of a service the updater found on the machine of the journal.
 */
final readonly class FoundSignInReader
{
    public function __construct(private UpdateFolder $updates) {}

    /**
     * The sign-ins, in the order of the program; empty for a service that may not be looked for.
     *
     * @param  OutsideService  $service
     * @return list<FoundSignIn>
     */
    public function read(OutsideService $service): array
    {
        if (! $service instanceof SignInLine || ! $service->canBeLookedFor()) {
            return [];
        }

        $key = $service->key();

        $ofService = array_filter(
            $this->updates->signIns(),
            static fn (FoundSignIn $found): bool => $found->service === $key,
        );

        return array_values($ofService);
    }
}
