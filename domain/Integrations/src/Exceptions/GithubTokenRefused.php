<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Deprecated\Http\Responses\PlainTextResponse;
use App\Deprecated\Notifications\Contracts\Refusals\FieldRefusal;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;
use Throwable;

/**
 * GitHub did not accept the token, or did not answer, so no account is connected with it. A form shows it beside the
 * field it names; a script on the owner's machine prints it as it reads.
 *
 * @deprecated
 */
final class GithubTokenRefused extends RuntimeException implements FieldRefusal
{
    private function __construct(
        string $message,
        private readonly string $formField,
        private readonly bool $isBadToken,
        Throwable|null $cause = null,
    ) {
        parent::__construct($message, 0, $cause);
    }

    public static function badCredentials(string $formField): self
    {
        return new self('GitHub did not accept this token. Check that it is whole and has not expired.', $formField, true);
    }

    public static function unanswered(string $formField, Throwable|null $cause = null): self
    {
        $message = 'GitHub did not answer, so the token could not be checked. Try again in a moment.';

        return new self($message, $formField, false, $cause);
    }

    /**
     * Whether GitHub refused the token itself, rather than not answering.
     */
    public function isBadCredentials(): bool
    {
        return $this->isBadToken;
    }

    public function field(): string
    {
        return $this->formField;
    }

    public function fieldError(): string
    {
        return $this->getMessage();
    }

    /**
     * A script's request, which has no session, reads the refusal as plain text; a page's is answered by the web's
     * refusal rendering.
     */
    public function render(Request $request): Response|null
    {
        if ($request->hasSession()) {
            return null;
        }

        return new PlainTextResponse($this->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
