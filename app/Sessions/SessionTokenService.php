<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Agents\Exceptions\CredentialRefused;
use App\Agents\Models\AgentSession;
use App\Sessions\Models\SessionToken;
use App\Sessions\Models\SessionTurn;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Issues and revokes the credential of a start. The token is handed out once and only its hash is stored.
 */
final readonly class SessionTokenService
{
    public function __construct(private Encrypter $encryption) {}

    /**
     * A new token for the session's next run: its first, or one in place of the last, whose run has ended.
     *
     * @return string the token, which the journal never shows or stores again
     */
    public function newTokenFor(AgentSession $session): string
    {
        $token = Str::random(64);
        $this->replaceTokenOf($session, $token);

        return $token;
    }

    /**
     * Makes the turn's credential usable before Docker can start it.
     */
    public function admitTurn(AgentSession $session, SessionTurn $turn): void
    {
        $token = $this->tokenForTurn($turn);
        $this->replaceTokenOf($session, $token);
    }

    /**
     * The same turn recovers its credential without storing it in plaintext.
     */
    public function tokenForTurn(SessionTurn $turn): string
    {
        $purpose = "journal-turn-token:{$turn->session_id}:{$turn->id}";

        return hash_hmac('sha256', $purpose, $this->encryption->getKey());
    }

    private function replaceTokenOf(AgentSession $session, #[SensitiveParameter] string $token): void
    {
        $digest = self::digestOf($token);
        $credential = $session->loadMissing('sessionToken')->sessionToken;

        if ($credential === null) {
            new SessionToken()->issueFor($session, $digest);

            return;
        }

        $credential->rotateTo($digest);
    }

    /**
     * Issues the token a host machine made for a terminal session: the journal only ever sees its digest.
     */
    public function issueDigest(AgentSession $session, string $digest): void
    {
        new SessionToken()->issueFor($session, $digest);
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
