<?php

declare(strict_types=1);

namespace App\Engine\States\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Override;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Too many calls of one actor wait for its stack, or one waited too long. The call can be sent again a moment later.
 */
final class StackBusy extends RuntimeException implements HttpExceptionInterface, ShouldntReport
{
    /**
     * After how many seconds the call can be sent again.
     */
    private const int SECONDS_UNTIL_RETRY = 1;

    public function __construct()
    {
        parent::__construct(__('core.prompts.stack_busy'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getStatusCode(): int
    {
        return Response::HTTP_SERVICE_UNAVAILABLE;
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, int>
     */
    #[Override]
    public function getHeaders(): array
    {
        return ['Retry-After' => self::SECONDS_UNTIL_RETRY];
    }
}
