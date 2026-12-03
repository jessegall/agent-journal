<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Agents\Exceptions\CredentialRefused;
use App\Agents\Models\AgentSession;
use App\Sessions\Models\SessionToken;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Issues and revokes the credential of a start. The token is handed out once and only its hash is stored.
 */
final readonly class SessionTokenService
{
    /**
     * A new token for the session's next run: its first, or one in place of the last, whose run has ended.
     *
     * @return string the token, which the journal never shows or stores again
     */
    public function newTokenFor(AgentSession $session): string
    {
        $token = Str::random(64);
        $digest = self::digestOf($token);
        $credential = $session->loadMissing('sessionToken')->sessionToken;

        if ($credential === null) {
            new SessionToken()->issueFor($session, $digest);
        } else {
            $credential->rotateTo($digest);
        }

        return $token;
    }

    public function revoke(AgentSession $session): void
    {
        $credential = $session->loadMissing('sessionToken')->sessionToken ?? throw CredentialRefused::unknown();
        $credential->revokeAt(CarbonImmutable::now());
    }

    public static function digestOf(string $token): string
    {
        return hash('sha256', $token);
    }
}
