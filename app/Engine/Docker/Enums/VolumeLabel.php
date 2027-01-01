<?php

declare(strict_types=1);

namespace App\Engine\Docker\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The labels that say whose volume it is; the installation one also stands on containers and images.
 */
enum VolumeLabel: string
{
    use ComparesSelf;
    case Installation = 'journal.installation';
    case Storage = 'journal.storage';
    case Generation = 'journal.generation';
    case Purpose = 'journal.purpose';

    /**
     * The label that says which installation made a container or an image.
     *
     * @param  string  $installationId
     * @return array<string, string>
     */
    public static function markOf(string $installationId): array
    {
        return [self::Installation->value => $installationId];
    }
}
