<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Enums\HandoffStep;
use App\Connections\Integrations\Values\AttemptCookie;
use App\Connections\Integrations\Values\ChallengeStep;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\IntegrationApplication;
use App\Models\Connections\IntegrationHandoff;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Carries a Connect from the owner's signed-in tab to the provider through one-use steps: the callback origin gives
 * the browser a cookie for this attempt alone, the owner's own session confirms it started the attempt, and only
 * that browser, with that cookie, is sent on to the provider with a fresh state and PKCE challenge.
 */
final readonly class BrowserHandoff
{
    public function __construct(
        private IntegrationSecrets $secrets,
        private ConnectPolicies $policies,
        private IntegrationRegistry $registry,
        private AuthorizationRequest $authorization,
        #[Config('journal.integrations.callback_origin')]
        private string $callbackOrigin,
        #[Config('app.url')]
        private string $journalAddress,
    ) {}

    /**
     * The first step's address on the callback origin, minted for the attempt the owner just started or continued.
     */
    public function start(ConnectAttempt $attempt, CarbonImmutable $now): string
    {
        return $this->stepUrl($attempt, HandoffStep::Handoff, $now);
    }

    /**
     * On the callback origin: spends the handoff code, gives this browser the attempt's cookie and sends it back to
     * the owner's tab to confirm.
     */
    public function handoff(string $code, CarbonImmutable $now): ChallengeStep
    {
        $attempt = $this->spend($code, HandoffStep::Handoff, $now, function (ConnectAttempt $attempt): void {
            if ($attempt->phase->hasEnded()) {
                throw IntegrationAttemptRefused::codeSpent();
            }
        });
        $browser = Str::random(43);
        $attempt->bindBrowser(hash('sha256', $browser));
        $challenge = IntegrationHandoff::create($attempt, HandoffStep::Challenge, $now);
        $address = rtrim($this->journalAddress, '/')."/project-connections/integrations/challenge/{$challenge}";

        $cookie = new AttemptCookie($attempt->id, $browser);

        return new ChallengeStep($address, $cookie, $attempt->expires_at->getTimestamp());
    }

    /**
     * On the owner's tab: spends the challenge for the owner who started the attempt and sends the browser on.
     */
    public function challenge(string $code, string $ownerType, string $ownerId, CarbonImmutable $now): string
    {
        $isOwner = function (ConnectAttempt $attempt) use ($ownerType, $ownerId): void {
            if ($attempt->owner_type !== $ownerType || $attempt->owner_id !== $ownerId) {
                throw IntegrationAttemptRefused::browserMismatch();
            }
        };
        $attempt = $this->spend($code, HandoffStep::Challenge, $now, $isOwner);

        return $this->stepUrl($attempt, HandoffStep::Continue, $now);
    }

    /**
     * On the callback origin: spends the continue code with the attempt's cookie, then opens the provider's consent.
     *
     * @param  list<AttemptCookie>  $cookies  the attempt cookies the browser sent, one of which must be this attempt's
     */
    public function continue(string $code, array $cookies, CarbonImmutable $now): string
    {
        $browser = '';
        $isOwnBrowser = function (ConnectAttempt $attempt) use ($cookies, &$browser): void {
            $browser = AttemptCookie::browserOf($cookies, $attempt->id);

            if (! hash_equals((string) $attempt->browser_digest, hash('sha256', $browser))) {
                throw IntegrationAttemptRefused::browserMismatch();
            }
        };
        $attempt = $this->spend($code, HandoffStep::Continue, $now, $isOwnBrowser);
        $application = IntegrationApplication::query()->findOrFail($attempt->application_id);

        if (! $application->isRegistered()) {
            throw IntegrationAttemptRefused::notRegistered();
        }

        $state = Str::random(43);
        $verifier = Str::random(64);
        $verifierRef = 'verifier-'.strtolower((string) Str::ulid());
        $this->secrets->stageValue($verifierRef, $attempt->id, $verifier);
        $attempt->awaitConsent(hash('sha256', $state), hash('sha256', $browser), $verifierRef);
        $policy = $this->policies->policyOf($application, $attempt->redirect_uri);
        $definition = $this->registry->get($attempt->provider)->definition;

        return $this->authorization->url($policy, $definition, $attempt->redirect_uri, $state, $verifier);
    }

    private function stepUrl(ConnectAttempt $attempt, HandoffStep $step, CarbonImmutable $now): string
    {
        $code = IntegrationHandoff::create($attempt, $step, $now);

        return CallbackAddress::at($this->callbackOrigin)->stepUrl($step->value, $code);
    }

    /**
     * Spends the step's code once and answers its attempt: the code's row is locked in the command's transaction, the
     * step's own check of the attempt runs, and only then is the code marked spent, so a failed check leaves it unspent.
     *
     * @param  Closure(ConnectAttempt): void  $check  refuses, by throwing, an attempt the step cannot go on with
     */
    private function spend(string $code, HandoffStep $step, CarbonImmutable $now, Closure $check): ConnectAttempt
    {
        $handoff = IntegrationHandoff::findLockedOfCode($code, $step);
        $attempt = ConnectAttempt::query()->findOrFail($handoff->attempt_id);
        $check($attempt);
        $handoff->markSpent($now);

        return $attempt;
    }
}
