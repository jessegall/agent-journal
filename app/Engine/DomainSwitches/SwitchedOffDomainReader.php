<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches;

use App\Engine\DomainSwitches\Models\DomainSwitch;
use Illuminate\Database\QueryException;

/**
 * Reads the domains a user switched off.
 */
final readonly class SwitchedOffDomainReader
{
    /**
     * The class of every domain switched off; none while the switches cannot be read: before the first migration, or
     * where no database answers, such as while the frontend is built on the machine, so every listed domain is on.
     *
     * @return list<string>
     */
    public function classes(): array
    {
        try {
            return DomainSwitch::query()->switchedOff()->pluck('domain')->values()->all();
        } catch (QueryException) {
            return [];
        }
    }
}
