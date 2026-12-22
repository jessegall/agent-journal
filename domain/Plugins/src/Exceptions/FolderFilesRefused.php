<?php

declare(strict_types=1);

namespace Domain\Plugins\Exceptions;

use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * A computer sent files for a check run the journal does not take.
 */
final class FolderFilesRefused extends HttpException
{
    /**
     * The sender is no process the journal runs on a computer.
     */
    public static function unknownKey(): self
    {
        return new self(Response::HTTP_UNAUTHORIZED, __('plugins.refused.files_unknown_key'));
    }

    /**
     * The process was not asked for the files of the run, or sent them already.
     */
    public static function notAsked(): self
    {
        return new self(Response::HTTP_FORBIDDEN, __('plugins.refused.files_not_asked'));
    }

    /**
     * The files are more than the journal takes for one check.
     */
    public static function tooLarge(): self
    {
        return new self(Response::HTTP_REQUEST_ENTITY_TOO_LARGE, __('plugins.refused.files_too_large'));
    }
}
