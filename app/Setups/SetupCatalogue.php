<?php

declare(strict_types=1);

namespace App\Setups;

use App\Setups\Dtos\Support\Setup;
use App\Setups\Exceptions\SetupUndeclared;

/**
 * Every setup the journal offers the owner, in the order they are offered.
 */
final readonly class SetupCatalogue
{
    public function __construct(private WelcomeSetup $welcome) {}

    /**
     * @return list<Setup>
     */
    public function all(): array
    {
        return [$this->welcome->declare()];
    }

    /**
     * @throws SetupUndeclared when no setup is declared under the key
     */
    public function find(string $key): Setup
    {
        foreach ($this->all() as $setup) {
            if ($setup->key === $key) {
                return $setup;
            }
        }

        throw SetupUndeclared::setup($key);
    }
}
