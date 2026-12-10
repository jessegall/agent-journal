<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use Illuminate\Http\Response;
use RuntimeException;

/**
 * A Git read the clone relay does not pass on: the clone reads only the status, with an empty body.
 *
 * @deprecated
 */
final class GitRelayRefused extends RuntimeException
{
    private function __construct(string $message, private readonly int $status)
    {
        parent::__construct($message);
    }

    public static function serviceNotAllowed(): self
    {
        return new self('The relay passes on only git-upload-pack.', Response::HTTP_FORBIDDEN);
    }

    public static function bodyTooLarge(int $byteLimit): self
    {
        $message = "A clone's request body holds at most {$byteLimit} bytes.";

        return new self($message, Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
    }

    public static function encodingUnknown(): self
    {
        return new self('The relay reads no such request body encoding.', Response::HTTP_UNSUPPORTED_MEDIA_TYPE);
    }

    public static function notCloning(): self
    {
        return new self('No running clone of that import holds this credential.', Response::HTTP_UNAUTHORIZED);
    }

    public static function upstreamFailed(): self
    {
        return new self('GitHub did not give the read.', Response::HTTP_BAD_GATEWAY);
    }

    public function render(): Response
    {
        return new Response('', $this->status);
    }
}
