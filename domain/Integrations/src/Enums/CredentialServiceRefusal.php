<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use RuntimeException;

/**
 * The fixed reasons the credential service refuses an operation, sent in place of any upstream text, each turned back
 * into the refusal the app's callers expect.
 *
 * @deprecated
 */
enum CredentialServiceRefusal: string
{
    case TokenRefused = 'token_refused';
    case TokenUnanswered = 'token_unanswered';
    case Unreadable = 'unreadable';

    /**
     * The answer header that carries the refusal, so a streamed answer is refused before its body is read.
     */
    public const string HEADER = 'X-Credential-Refusal';

    public static function of(GithubTokenRefused|CredentialUnreadable $refusal): self
    {
        if (self::isCredentialUnreadable($refusal)) {
            return self::Unreadable;
        }

        if ($refusal->isBadCredentials()) {
            return self::TokenRefused;
        }

        return self::TokenUnanswered;
    }

    public function exception(GithubTokenUse $use, string $reference): RuntimeException
    {
        return match ($this) {
            self::TokenRefused => $use->refused(),
            self::TokenUnanswered => $use->unchecked(),
            self::Unreadable => CredentialUnreadable::at($reference),
        };
    }

    /** @phpstan-assert-if-true CredentialUnreadable $refusal */
    private static function isCredentialUnreadable(
        GithubTokenRefused|CredentialUnreadable $refusal,
    ): bool {
        return $refusal instanceof CredentialUnreadable;
    }
}
