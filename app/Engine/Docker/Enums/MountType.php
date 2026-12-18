<?php

declare(strict_types=1);

namespace App\Engine\Docker\Enums;

use App\Engine\Docker\Exceptions\MountReportInvalid;
use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * What a mount brings into a container: a folder of the daemon's machine, a named volume, or an empty in-memory folder
 * that covers what lies beneath it.
 */
enum MountType: string
{
    use ComparesSelf;
    case Bind = 'bind';
    case Volume = 'volume';
    case Tmpfs = 'tmpfs';

    /**
     * The source of a mount of this type as Docker reports it: a volume by its name, a bind by its path, and none
     * for a tmpfs, which has no source.
     *
     * @param  array<string, mixed>  $reported
     * @return Option<string>
     */
    public function sourceIn(array $reported): Option
    {
        return match ($this) {
            self::Volume => new Some((string) ($reported['Name'] ?? throw MountReportInvalid::field('Name'))),
            self::Bind => new Some((string) ($reported['Source'] ?? throw MountReportInvalid::field('Source'))),
            self::Tmpfs => None::create(),
        };
    }
}
