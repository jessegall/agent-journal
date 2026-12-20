<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\States\Contracts\WalkEffect;
use Override;

/**
 * A line a state yields for the driver to read with the hook's answer.
 */
final readonly class ContextLine implements WalkEffect
{
    public function __construct(public string $text) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(WalkResult $result, StateReceiver $receiver): void
    {
        $result->addContext($this->text);
    }
}
