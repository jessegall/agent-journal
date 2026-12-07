<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Actors\ActorReference;
use App\Support\Time\Contracts\ServerClock;
use Domain\Integrations\Data\GithubDeviceAttempt;
use Domain\Integrations\Data\GithubDeviceRequest;
use Domain\Integrations\Data\GithubDeviceTokenRequest;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Http\Data\DeviceLoginCheck;
use Domain\Integrations\Http\Data\DeviceLoginCode;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Fluent;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final readonly class GithubDeviceLogin
{
    private const string SESSION_KEY = 'github-device-attempt';

    private const string VERIFICATION_ADDRESS = 'https://github.com/login/device';

    public function __construct(
        private Factory $http,
        private GithubCredentialService $credentials,
        private Session $session,
        private Encrypter $encryption,
        private ServerClock $clock,
        #[Config('services.github.client_id')]
        private string $clientId,
    ) {}

    public function isAvailable(): bool
    {
        return $this->clientId !== '';
    }

    public function begin(): DeviceLoginCode
    {
        if (! $this->isAvailable()) {
            throw new ServiceUnavailableHttpException(null, 'GitHub sign-in is unavailable.');
        }

        return $this->beginFrom($this->requestCode());
    }

    /** @param Fluent<string, mixed> $report */
    private function beginFrom(Fluent $report): DeviceLoginCode
    {
        $code = $report->string('device_code')->toString();
        $userCode = $report->string('user_code')->toString();
        $seconds = $report->integer('interval');
        $expires = $report->integer('expires_in');

        if ($code === '' || $userCode === '' || $seconds < 1 || $expires < 1) {
            throw new ServiceUnavailableHttpException(null, 'GitHub did not issue a sign-in code.');
        }

        $now = $this->clock->now()->getTimestamp();

        $attempt = GithubDeviceAttempt::from([
            'deviceCode' => $code,
            'expiresAt' => $now + $expires,
            'checkAt' => $now + $seconds,
            'waitSeconds' => $seconds,
        ]);

        $this->save($attempt);

        return DeviceLoginCode::from([
            'userCode' => $userCode,
            'verificationAddress' => self::VERIFICATION_ADDRESS,
            'waitSeconds' => $seconds,
        ]);
    }

    /** @param callable(VerifiedCredential): mixed $connect */
    public function check(ActorReference $owner, callable $connect): DeviceLoginCheck
    {
        $sealed = $this->session->get(self::SESSION_KEY);

        if (! is_string($sealed) || ! $this->isAvailable()) {
            return $this->finish('Start a new GitHub sign-in.');
        }

        $attempt = GithubDeviceAttempt::from($this->encryption->decrypt($sealed));
        $now = $this->clock->now()->getTimestamp();

        if ($attempt->expiresAt <= $now) {
            return $this->finish('Your GitHub code expired. Start a new sign-in.');
        }

        return $this->checkWhenDue($attempt, $owner, $connect, $now);
    }

    /** @param callable(VerifiedCredential): mixed $connect */
    private function checkWhenDue(
        GithubDeviceAttempt $attempt,
        ActorReference $owner,
        callable $connect,
        int $now,
    ): DeviceLoginCheck {
        $untilCheck = $attempt->checkAt - $now;

        if ($untilCheck > 0) {
            return $this->waiting($untilCheck);
        }

        $report = $this->requestToken($attempt);

        return $this->finishCheck($report, $attempt, $owner, $connect, $now);
    }

    /**
     * @param  Fluent<string, mixed>  $report
     * @param  callable(VerifiedCredential): mixed  $connect
     */
    private function finishCheck(
        Fluent $report,
        GithubDeviceAttempt $attempt,
        ActorReference $owner,
        callable $connect,
        int $now,
    ): DeviceLoginCheck {
        $error = $report->string('error')->toString();

        if ($error === 'authorization_pending' || $error === 'slow_down') {
            $wait = $attempt->waitSeconds;

            if ($error === 'slow_down') {
                $wait = max($wait + 5, $report->integer('interval'));
            }

            $this->save($attempt->withCheckAt($now, $wait));

            return $this->waiting($wait);
        }

        $token = $report->string('access_token')->toString();

        if ($token === '') {
            return $this->finish('GitHub did not complete the sign-in. Start a new sign-in.');
        }

        $this->credentials->connect($token, $owner, CredentialSource::DeviceLogin, $connect);

        return $this->finish();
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

    private function save(GithubDeviceAttempt $attempt): void
    {
        $this->session->put(self::SESSION_KEY, $this->encryption->encrypt($attempt->toArray()));
    }

    private function waiting(int $seconds): DeviceLoginCheck
    {
        return DeviceLoginCheck::from(['isConnected' => false, 'waitSeconds' => $seconds, 'error' => null]);
    }

    private function finish(string|null $error = null): DeviceLoginCheck
    {
        $this->session->forget(self::SESSION_KEY);

        return DeviceLoginCheck::from(['isConnected' => $error === null, 'waitSeconds' => 0, 'error' => $error]);
    }
}
