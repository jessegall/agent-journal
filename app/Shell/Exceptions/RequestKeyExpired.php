<?php

declare(strict_types=1);

namespace App\Shell\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Bus\Contracts\ReceiptRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * A request key whose receipt is past its retention: the write it named is not run again and its answer is gone.
 *
 * @deprecated
 */
final class RequestKeyExpired extends RuntimeException implements CodedRefusal, CommandRefusal, ReceiptRefusal
{
    use RendersRefusal;

    public static function for(string $key): self
    {
        return new self(
            sprintf(
                'The request_key %s is past its retention and is not used again; read the current state, and send a new key for a new write.',
                $key,
            ),
        );
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::RequestKeyExpired;
    }

    protected function status(): int
    {
        return Response::HTTP_CONFLICT;
    }
}
