<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\States\Contracts\WalkEffect;
use Override;

/**
 * The one line an agent reads at the start of a session or after a compaction, which sends it to its overview. Any
 * other line yielded then is left out: what domains and extensions add there could grow past what a program lets
 * through.
 */
final readonly class StartLine implements WalkEffect
{
    public function __construct(public string $text) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(WalkResult $result, StateReceiver $receiver): void
    {
        $result->addStartLine($this->text);
    }
}
