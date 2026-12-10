<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * No searchable the caller may use has this key: an absent key and one the caller may not search read the same.
 *
 * @deprecated
 */
final class SearchableMissing extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function forKey(string $qualifiedKey): self
    {
        return new self("No search source is named {$qualifiedKey}.");
    }

    protected function status(): int
    {
        return 404;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::RecordUnavailable;
    }
}
