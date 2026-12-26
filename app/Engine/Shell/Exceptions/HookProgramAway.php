<?php

declare(strict_types=1);

namespace App\Engine\Shell\Exceptions;

use Override;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * The program that reads shell commands cannot be reached, as when it starts again. A request that needs it can be sent
 * again a moment later.
 */
final class HookProgramAway extends RuntimeException implements HttpExceptionInterface
{
    /**
     * After how many seconds the request can be sent again.
     */
    private const int SECONDS_UNTIL_RETRY = 1;

    public function __construct(string $address, Throwable $previous)
    {
        $message = __('core.engine.shell.hook_program_away', ['address' => $address]);

        parent::__construct($message, 0, $previous);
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
