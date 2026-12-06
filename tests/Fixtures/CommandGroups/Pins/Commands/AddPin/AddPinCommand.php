<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Pins\Commands\AddPin;

use App\Bus\Command;
use Tests\Fixtures\CommandGroups\Pins\Contracts\PinCommand;

/**
 * Pins a note: it implements its group, whose group belongs to no entity.
 *
 * @extends Command<null>
 */
final readonly class AddPinCommand extends Command implements PinCommand {}
