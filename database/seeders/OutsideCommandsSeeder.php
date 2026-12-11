<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Deprecated\Bus\OutsideCommandAllowance;
use App\Deprecated\Domains\Contracts\DomainAvailability;
use App\Deprecated\Domains\DomainRegistry;
use Illuminate\Database\Seeder;
use PhpOption\Option;

abstract class OutsideCommandsSeeder extends Seeder
{
    public function __construct(private DomainRegistry $domains, private DomainAvailability $availability) {}

    final public function run(OutsideCommandAllowance $outsideCommands): void
    {
        $wasAllowed = $outsideCommands->isAllowed();
        $outsideCommands->allow();

        try {
            $this->seed();
        } finally {
            if (! $wasAllowed) {
                $outsideCommands->forbid();
            }
        }
    }

    abstract protected function seed(): void;

    /** @param class-string<Seeder> $seeder */
    protected function seedDomain(string $seeder): void
    {
        $domain = $this->domains->ownerOfClass($seeder);

        if ($this->isAvailableDomain($domain)) {
            $this->call($seeder);
        }
    }

    /**
     * Whether the seeder belongs to a domain that is switched on.
     */
    private function isAvailableDomain(Option $domain): bool
    {
        return $domain->isDefined() && $this->availability->isEnabled($domain->get()->name);
    }
}
