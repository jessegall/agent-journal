<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Time\Contracts\ServerClock;
use Domain\Integrations\Data\GithubDeviceAttempt;
use Domain\Integrations\Data\GithubDeviceRequest;
use Domain\Integrations\Data\GithubDeviceTokenRequest;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Exceptions\GithubDeviceAttemptsFull;
use Domain\Integrations\Http\Data\DeviceLoginCode;
use Domain\Integrations\Http\Data\DeviceLoginStatus;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * GitHub's device sign-in for the owner: each begun sign-in has its own public id, and its due exchange connects once.
 *
 * @deprecated
 */
final readonly class GithubDeviceLogin
{
    private const string SCOPE_SESSION_KEY = 'github-device-scope';

    private const string VERIFICATION_ADDRESS = 'https://github.com/login/device';

    public function __construct(
        private Factory $http,
        private GithubCredentialService $credentials,
        private GithubDeviceAttemptStore $attempts,
        private Session $session,
        private ServerClock $clock,
        #[Config('services.github.client_id')]
        private string $clientId,
    ) {}

    public function isAvailable(): bool
    {
        return $this->clientId !== '';
    }

    /**
     * @throws GithubDeviceAttemptsFull
     */
    public function begin(ActorReference $owner): DeviceLoginCode
    {
        if (! $this->isAvailable()) {
            throw new ServiceUnavailableHttpException(null, 'GitHub sign-in is unavailable.');
        }

        return $this->beginFrom($this->requestCode(), $owner);
    }

    /**
     * @param  Fluent<string, mixed>  $report
     */
    private function beginFrom(Fluent $report, ActorReference $owner): DeviceLoginCode
    {
        $code = $report->string('device_code')->toString();
        $userCode = $report->string('user_code')->toString();
        $seconds = $report->integer('interval');
        $expires = $report->integer('expires_in');

        if ($this->hasIncompleteDeviceCode($code, $userCode, $seconds, $expires)) {
            throw new ServiceUnavailableHttpException(null, 'GitHub did not issue a sign-in code.');
        }

        $now = $this->clock->now()->getTimestamp();

        $attempt = GithubDeviceAttempt::from([
            'deviceCode' => $code,
            'expiresAt' => $now + $expires,
            'pollAt' => $now + $seconds,
            'waitSeconds' => $seconds,
        ]);

        $attemptId = $this->attempts->add($this->scopeOf($owner), $attempt);

        return DeviceLoginCode::from([
            'attemptId' => $attemptId,
            'userCode' => $userCode,
            'verificationAddress' => self::VERIFICATION_ADDRESS,
            'waitSeconds' => $seconds,
        ]);
    }

    /**
     * Exchanges the owner's named sign-in of this session when it is due; an unknown or foreign one has ended.
     *
     * @param  callable(VerifiedCredential): mixed  $connect
     */
    public function validate(ActorReference $owner, string $attemptId, callable $connect): DeviceLoginStatus
    {
        if (! $this->isAvailable()) {
            return DeviceLoginStatus::restart();
        }

        $key = new GithubDeviceAttemptKey($this->scopeOf($owner), $attemptId);

        return $this->attempts->exchange($key, fn () => $this->validateHeld($key, $owner, $connect));
    }

    /**
     * Ends only the owner's named sign-in of this session; an account it connected stays connected.
     */
    public function cancel(ActorReference $owner, string $attemptId): DeviceLoginStatus
    {
        $this->attempts->cancel(new GithubDeviceAttemptKey($this->scopeOf($owner), $attemptId));

        return DeviceLoginStatus::restart();
    }

    /**
     * @param  callable(VerifiedCredential): mixed  $connect
     */
    private function validateHeld(
        GithubDeviceAttemptKey $key,
        ActorReference $owner,
        callable $connect,
    ): DeviceLoginStatus {
        $finished = $this->attempts->finished($key);

        if ($finished !== null) {
            return $finished;
        }

        $attempt = $this->attempts->attempt($key);

        if ($attempt === null) {
            return DeviceLoginStatus::restart();
        }

        $now = $this->clock->now()->getTimestamp();

        if ($this->hasExpired($attempt, $now)) {
            return $this->end($key, 'Your GitHub code expired. Start a new sign-in.');
        }

        return $this->pollWhenDue($attempt, $key, $owner, $connect, $now);
    }

    /**
     * @param  callable(VerifiedCredential): mixed  $connect
     */
    private function pollWhenDue(
        GithubDeviceAttempt $attempt,
        GithubDeviceAttemptKey $key,
        ActorReference $owner,
        callable $connect,
        int $now,
    ): DeviceLoginStatus {
        $untilValidation = $attempt->pollAt - $now;

        if ($this->mustWaitToPoll($untilValidation)) {
            return DeviceLoginStatus::waiting($untilValidation);
        }

        $report = $this->requestToken($attempt);

        return $this->finishPoll($report, $attempt, $key, $owner, $connect, $now);
    }

    /**
     * @param  Fluent<string, mixed>  $report
     * @param  callable(VerifiedCredential): mixed  $connect
     */
    private function finishPoll(
        Fluent $report,
        GithubDeviceAttempt $attempt,
        GithubDeviceAttemptKey $key,
        ActorReference $owner,
        callable $connect,
        int $now,
    ): DeviceLoginStatus {
        $error = $report->string('error')->toString();

        if ($this->shouldPollAgain($error)) {
            $wait = $attempt->waitSeconds;

            if ($this->shouldSlowPolling($error)) {
                $wait = max($wait + 5, $report->integer('interval'));
            }

            $this->attempts->save($key, $attempt->withPollAt($now, $wait));

            return DeviceLoginStatus::waiting($wait);
        }

        $token = $report->string('access_token')->toString();

        if (! $this->hasToken($token)) {
            return $this->end($key, 'GitHub did not complete the sign-in. Start a new sign-in.');
        }

        $this->credentials->connect($token, $owner, CredentialSource::DeviceLogin, $connect);

        $connected = DeviceLoginStatus::connected();
        $this->attempts->finish($key, $connected);

        return $connected;
    }

    /** @return Fluent<string, mixed> */
    private function requestCode(): Fluent
    {
        $request = GithubDeviceRequest::from(['clientId' => $this->clientId]);

        return $this->github()->post('device/code', $request)->throw()->fluent();
    }

    /** @return Fluent<string, mixed> */
    private function requestToken(GithubDeviceAttempt $attempt): Fluent
    {
        $request = GithubDeviceTokenRequest::from([
            'clientId' => $this->clientId,
            'deviceCode' => $attempt->deviceCode,
        ]);

        return $this->github()->post('oauth/access_token', $request)->throw()->fluent();
    }

    private function github(): PendingRequest
    {
        return $this->http->baseUrl('https://github.com/login')->asForm()->acceptJson()
            ->withoutRedirecting()->timeout(10);
    }

    private function end(GithubDeviceAttemptKey $key, string $error): DeviceLoginStatus
    {
        $this->attempts->forget($key);

        return DeviceLoginStatus::ended($error);
    }

    /**
     * The digest of this session's sign-in token and its owner, so a sign-in answers only the session and owner that
     * began it. The token outlives a regenerated session id; the routes lock the session, so one token is made.
     */
    private function scopeOf(ActorReference $owner): string
    {
        $token = $this->session->get(self::SCOPE_SESSION_KEY);

        if (! is_string($token)) {
            $token = Str::random(40);
            $this->session->put(self::SCOPE_SESSION_KEY, $token);
        }

        return hash('sha256', $token."\n".$owner->text());
    }

    /** @phpstan-assert-if-true !'' $token */
    private function hasToken(mixed $token): bool
    {
        return $token !== '';
    }

    private function hasExpired(GithubDeviceAttempt $attempt, int $now): bool
    {
        return $attempt->expiresAt <= $now;
    }

    /**
     * @phpstan-assert-if-false !='' $code
     * @phpstan-assert-if-false !='' $userCode
     */
    private function hasIncompleteDeviceCode(string $code, string $userCode, int $seconds, int $expires): bool
    {
        return $code === '' || $userCode === '' || $seconds < 1 || $expires < 1;
    }

    private function mustWaitToPoll(int $untilValidation): bool
    {
        return $untilValidation > 0;
    }

    private function shouldPollAgain(string $error): bool
    {
        return $error === 'authorization_pending' || $error === 'slow_down';
    }

    private function shouldSlowPolling(string $error): bool
    {
        return $error === 'slow_down';
    }
}
