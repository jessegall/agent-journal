<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a segment of a shell line does, in the order a line's actions are listed.
 */
enum Action: string
{
    use ComparesSelf;
    case Read = 'read';
    case Write = 'write';
    case Edit = 'edit';
    case Delete = 'delete';
    case Network = 'network';
    case ProcessControl = 'process_control';
    case Elevate = 'elevate';
    case VersionControl = 'version_control';
    case PackageInstall = 'package_install';
    case Verification = 'verification';
    case Build = 'build';

    /**
     * The actions given, once each, in the order of this enum.
     *
     * @param  list<self>  $actions
     * @return list<self>
     */
    public static function ordered(array $actions): array
    {
        $selected = [];

        foreach (self::cases() as $action) {
            if (in_array($action, $actions, true)) {
                $selected[] = $action;
            }
        }

        return $selected;
    }
}
