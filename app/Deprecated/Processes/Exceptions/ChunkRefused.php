<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A captured chunk the journal cannot append as sent: its bytes are not strict base64, or it starts past the end of
 * what the journal already holds, which would leave a gap in the stream.
 *
 * @deprecated
 */
final class ChunkRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function malformed(string $runId): self
    {
        return new self("A chunk of run {$runId} is not strict base64, so none of it is kept; send it again whole.");
    }

    public static function gap(string $runId, int $offset, int $stored): self
    {
        return new self("A chunk of run {$runId} starts at {$offset}, past the {$stored} bytes held; send from {$stored}.");
    }

    protected function status(): int
    {
        return 409;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::StateBlocked;
    }
}
