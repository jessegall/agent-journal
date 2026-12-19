<?php

declare(strict_types=1);

namespace Domain\Toolkits\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A release file whose bytes are not the ones its install step was reviewed with.
 */
final class ReleaseFileRefused extends DomainRefusal
{
    /**
     * Refuses a file taken from a download whose bytes do not match its digest.
     */
    public static function digest(string $member): self
    {
        return new self('toolkit.release_file_digest', __('toolkits.refused.release_file_digest', [
            'member' => $member,
        ]));
    }
}
