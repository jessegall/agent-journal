<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A settings change made against an older revision than the stored one: read again and decide whether to retry.
 *
 * @deprecated
 */
final class SettingsConflict extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function for(string $owner, string $key, int $expectedRevision, int $currentRevision): self
    {
        return new self(
            sprintf(
                'The settings of %s changed since revision %s; they are at revision %s now, so %s was not changed.',
                $owner,
                $expectedRevision,
                $currentRevision,
                $key,
            ),
        );
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }
}
