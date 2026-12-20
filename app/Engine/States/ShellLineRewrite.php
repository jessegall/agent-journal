<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\States\Contracts\WalkEffect;
use Override;

/**
 * What a state yields to have the requested shell tool run another line in place of the one requested.
 */
final readonly class ShellLineRewrite implements WalkEffect
{
    public function __construct(public string $command) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(WalkResult $result, StateReceiver $receiver): void
    {
        $result->rewriteShellLine($this->command);
    }
}
