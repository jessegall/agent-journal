<?php

declare(strict_types=1);

namespace App\Search\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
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
