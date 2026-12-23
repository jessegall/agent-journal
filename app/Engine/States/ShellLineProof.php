<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\States\Contracts\WalkEffect;
use Override;

/**
 * What a state yields when it proved that the requested shell line leaves every file as it is, so nobody has to look for
 * what it changed.
 */
final readonly class ShellLineProof implements WalkEffect
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(WalkResult $result, StateReceiver $receiver): void
    {
        $result->noteReadOnly();
    }
}
