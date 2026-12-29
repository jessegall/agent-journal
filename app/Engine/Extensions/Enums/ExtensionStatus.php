<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where an extension stands, worked out from the updater, the list of what is installed and the switches.
 */
enum ExtensionStatus: string
{
    use ComparesSelf;
    case Installing = 'installing';
    case Uninstalling = 'uninstalling';
    case CouldntInstall = 'couldnt_install';
    case On = 'on';
    case Off = 'off';
    case SwitchedOffFromOutside = 'switched_off_from_outside';
    case LeftOut = 'left_out';
    case KeptData = 'kept_data';
    case NotInstalled = 'not_installed';

    /**
     * Whether the running journal holds the extension.
     */
    public function isInstalled(): bool
    {
        return match ($this) {
            self::On, self::Off, self::SwitchedOffFromOutside, self::LeftOut => true,
            self::Installing, self::Uninstalling, self::CouldntInstall, self::KeptData, self::NotInstalled => false,
        };
    }
}
