<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use Domain\Chat\Contracts\Docking\CardContext as CardContextContract;
use Domain\Chat\Contracts\Docking\DestinationGate;
use Domain\Chat\Support\Cards\DockDestination;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A card context, offering only the pages the gate knows.
 *
 * @deprecated
 */
final readonly class CardContext implements CardContextContract
{
    public function __construct(private DestinationGate $gate) {}

    public function permittedDestination(DockDestination $destination): Option
    {
        if ($this->gate->isDeclared($destination)) {
            return Some::create($destination);
        }

        return None::create();
    }
}
