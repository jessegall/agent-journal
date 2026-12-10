<?php

declare(strict_types=1);

namespace App\Http\Commands\RecordRequest;

use App\Bus\Attributes\HandledBy;
use App\Http\HttpCommand;
use App\Http\Requests\Log\Dtos\RecordedRequest;

/**
 * Keeps a request in the rolling request log once its response went out, its secrets already masked, and tells an
 * open request log page unless the request was that page's own read. Only the request log middleware runs it.
 *
 * @extends HttpCommand<null>
 */
#[HandledBy(RecordRequestHandler::class)]
final readonly class RecordRequestCommand extends HttpCommand
{
    /**
     * The trusted work the request log middleware runs the command as.
     */
    public const string WORK = 'request log';

    public function __construct(public RecordedRequest $request, public bool $isLogRead) {}
}
