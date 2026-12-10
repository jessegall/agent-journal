<?php

declare(strict_types=1);

namespace App\Projects\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Http\Responses\PlainTextResponse;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * A folder report the journal no longer waits for: the script on the owner's machine prints the refusal as it reads.
 *
 * @deprecated
 */
final class FolderReportRefused extends RuntimeException implements CommandRefusal
{
    public static function codeUnknown(): self
    {
        return new self('This link command no longer works: copy a new one from the Projects page.');
    }

    public function render(): Response
    {
        return new PlainTextResponse("{$this->getMessage()}\n", Response::HTTP_UNAUTHORIZED);
    }
}
