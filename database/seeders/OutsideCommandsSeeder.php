<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Bus\OutsideCommandAllowance;
use App\Domains\Contracts\DomainAvailability;
use App\Domains\DomainRegistry;
use Illuminate\Database\Seeder;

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

        if ($domain->isDefined() && $this->availability->isEnabled($domain->get()->name)) {
            $this->call($seeder);
        }
    }
}
