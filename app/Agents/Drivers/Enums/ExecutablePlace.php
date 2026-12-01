<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Enums;

/**
 * Where a driver's executable is run from: as the host finds it, as the sealed copy a connected machine's installer made,
 * which the host opens by the name it was sealed under, from the agent image a contained session runs in, or as the
 * machine's own PATH finds it for an agent placed on the machine, with the machine's own login.
 */
enum ExecutablePlace: string
{
    case Host = 'host';
    case Sealed = 'sealed';
    case Image = 'image';
    case Machine = 'machine';

    /**
     * Whether the driver signs in with the machine's own login: on the machine itself, and on a connected machine,
     * which the journal's saved accounts never reach.
     */
    public function usesMachineLogin(): bool
    {
        return $this === self::Machine || $this === self::Sealed;
    }
}
