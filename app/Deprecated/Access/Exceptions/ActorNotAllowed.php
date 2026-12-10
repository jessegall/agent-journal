<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The actor has no authority the journal can evaluate; the message names the kind of actor, never its content.
 *
 * @deprecated
 */
final class ActorNotAllowed extends RuntimeException implements CommandRefusal
{
    public static function withoutStoredAuthority(string $type, Throwable|null $previous = null): self
    {
        return new self(
            "A {$type} has no stored authority another actor's request could evaluate.",
            previous: $previous,
        );
    }

    /**
     * Every transport answers a refusal as forbidden: 403 over HTTP, with the safe message alone. A signed agent call
     * gets none here, so the journal answers it with the coded refusal every signed call answers with.
     */
    public function render(Request|null $request = null): JsonResponse|null
    {
        if ($request?->is('agent/*') === true) {
            return null;
        }

        return new JsonResponse(['message' => $this->getMessage()], Response::HTTP_FORBIDDEN);
    }
}
