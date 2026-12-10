<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Pins\Commands\AddPin;

use Tests\Fixtures\CommandGroups\Pins\PinCommand;

/**
 * Pins a note: it implements its group, whose group belongs to no entity.
 *
 * @extends PinCommand<null>
 */
final readonly class AddPinCommand extends PinCommand {}
