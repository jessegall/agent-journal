<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DeleteDockItemsOfTypes;

use Domain\Chat\Commands\ChatCommand;

/**
 * Deletes the docked cards of the records of these types, in every chat.
 *
 * @extends ChatCommand<null>
 */
final readonly class DeleteDockItemsOfTypesCommand extends ChatCommand
{
    /**
     * @param  list<string>  $types
     */
    public function __construct(public array $types) {}
}
