<?php

declare(strict_types=1);

namespace App\Values;

use App\Accounts\AccountStartRecipe;
use App\Sessions\Enums\TransportProfileType;

/**
 * The saved account a driver start signs in with: the recipe its adapter checked, the reference that names the start
 * to the journal's relays, and the account's folder.
 */
final readonly class DriverAccount
{
    public function __construct(
        public AccountStartRecipe $recipe,
        public string $startReference,
        /**
         * the account's folder on the host
         */
        public string|null $folder = null,
    ) {}

    public function loadsJournalServer(): bool
    {
        return $this->recipe->transportProfile !== TransportProfileType::Cli;
    }
}
