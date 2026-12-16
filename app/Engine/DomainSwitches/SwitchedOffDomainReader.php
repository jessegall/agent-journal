<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches;

use App\Engine\DomainSwitches\Models\DomainSwitch;
use Illuminate\Container\Attributes\Config;

/**
 * Reads the domains a user switched off.
 */
final readonly class SwitchedOffDomainReader
{
    public function __construct(
        #[Config('journal.without_database')]
        private bool $withoutDatabase,
    ) {}

    /**
     * The class of every domain switched off; none where the code runs without a database, such as while the frontend
     * is written on the machine, and none before the first migration made the switches. Any other failure to read them
     * is thrown, so a server never runs a domain its user switched off.
     *
     * @return list<string>
     */
    public function classes(): array
    {
        if ($this->withoutDatabase || ! self::hasSwitches()) {
            return [];
        }

        return DomainSwitch::query()->switchedOff()->pluck('domain')->values()->all();
    }

    /**
     * Whether the table of the switches is there.
     */
    private static function hasSwitches(): bool
    {
        $switches = new DomainSwitch();

        return $switches->getConnection()->getSchemaBuilder()->hasTable($switches->getTable());
    }
}
