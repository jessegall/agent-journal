<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Http\Contracts\PrivateHttpClient;
use App\Engine\Http\Exceptions\TransportFailure;
use App\Engine\Options\Some;
use App\Engine\SignIns\Exceptions\SignInRefused;
use Domain\JournalLinks\Dto\TunlerLogin;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;
use Symfony\Component\HttpFoundation;

/**
 * Signs in at a Tunler server. Each request is sent once: after five wrong passwords it locks out everybody for a
 * while.
 */
final readonly class TunlerServer
{
    private const string VERSION = '/_tunler/version';

    private const string LOGIN = '/_tunler/login';

    private const string LOGOUT = '/_tunler/logout';

    private const string DOMAINS = '/_tunler/domains';

    /**
     * The header that carries the secret of an account.
     */
    private const string SECRET = 'X-Tunler-Secret';

    /**
     * What a server says when nobody has the user name yet, and a new account needs its own password too.
     */
    private const string NEEDS_MASTER_PASSWORD = 'master_password_required';

    private const int SECONDS = 15;

    private const int CONNECT_SECONDS = 5;

    public function __construct(private PrivateHttpClient $http) {}

    /**
     * Refuses an address where no Tunler server answers, before a password goes there.
     *
     * @param  string  $server
     *
     * @throws SignInRefused
     */
    public function assertAnswersAt(string $server): void
    {
        $response = $this->send(static fn (PendingRequest $request): Response => $request->get(self::VERSION), $server);

        if (! $response->ok() || ! is_string($response->json('version'))) {
            throw SignInRefused::at(Tunler::SERVER, __('journal-links.tunler.refused.no_server'));
        }
    }

    /**
     * Signs in and gives the secret the server made for this journal. An account nobody has yet is made with the
     * password of the server.
     *
     * @param  TunlerLogin  $login
     * @return string
     *
     * @throws SignInRefused
     */
    public function secretFor(#[SensitiveParameter] TunlerLogin $login): string
    {
        $answers = $login->toRequest();

        $response = $this->send(
            static fn (PendingRequest $request): Response => $request->post(self::LOGIN, $answers),
            $login->server,
        );

        if (! $response->ok()) {
            throw self::refusalOf($response, $login);
        }

        $secret = $response->json('secret');

        if (! is_string($secret) || $secret === '') {
            throw SignInRefused::at(Tunler::SERVER, __('journal-links.tunler.refused.no_server'));
        }

        return $secret;
    }

    /**
     * Refuses a secret the server does not know.
     *
     * @param  string  $server
     * @param  string  $secret
     *
     * @throws SignInRefused
     */
    public function assertTakes(string $server, #[SensitiveParameter] string $secret): void
    {
        $response = $this->send(
            static fn (PendingRequest $request): Response => $request
                ->withHeader(self::SECRET, $secret)
                ->get(self::DOMAINS),
            $server,
        );

        if (! $response->ok()) {
            throw SignInRefused::at(Tunler::SECRET, __('journal-links.tunler.refused.wrong'));
        }
    }

    /**
     * Has the server forget the secret. One it does not know any more is ended already.
     *
     * @param  string  $server
     * @param  string  $secret
     *
     * @throws SignInRefused when the server is not reached
     */
    public function endSecret(string $server, #[SensitiveParameter] string $secret): void
    {
        $response = $this->send(
            static fn (PendingRequest $request): Response => $request
                ->withHeader(self::SECRET, $secret)
                ->post(self::LOGOUT),
            $server,
        );

        if (! $response->successful() && ! $response->unauthorized()) {
            throw self::refusal(Tunler::SERVER, 'not_reached');
        }
    }

    /**
     * What the server answers to one request.
     *
     * @param  callable(PendingRequest): Response  $call
     * @param  string  $server
     * @return Response
     *
     * @throws SignInRefused when it is not reached
     */
    private function send(callable $call, string $server): Response
    {
        $request = $this->http->request()
            ->baseUrl("https://{$server}")
            ->timeout(self::SECONDS)
            ->connectTimeout(self::CONNECT_SECONDS)
            ->acceptJson();

        try {
            return $call($request);
        } catch (ConnectionException $lost) {
            $cause = new Some(TransportFailure::of($lost));

            throw SignInRefused::at(Tunler::SERVER, __('journal-links.tunler.refused.not_reached'), $cause);
        }
    }

    /**
     * What the server refused, at the field to change.
     */
    private static function refusalOf(Response $response, TunlerLogin $login): SignInRefused
    {
        if ($response->json('code') === self::NEEDS_MASTER_PASSWORD) {
            return SignInRefused::needs(Tunler::MASTER_PASSWORD);
        }

        $isNewAccount = $login->masterPassword->isDefined();
        $lastField = $isNewAccount ? Tunler::MASTER_PASSWORD : Tunler::PASSWORD;

        return match ($response->status()) {
            HttpFoundation\Response::HTTP_BAD_REQUEST => self::refusal(Tunler::PASSWORD, 'too_short'),
            HttpFoundation\Response::HTTP_UNAUTHORIZED => self::refusal(
                $lastField,
                $isNewAccount ? 'wrong' : 'taken_or_wrong',
            ),
            HttpFoundation\Response::HTTP_FORBIDDEN => self::refusal(Tunler::USERNAME, 'not_allowed'),
            HttpFoundation\Response::HTTP_CONFLICT => self::refusal(Tunler::USERNAME, 'taken'),
            HttpFoundation\Response::HTTP_TOO_MANY_REQUESTS => SignInRefused::at(
                $lastField,
                trans_choice('journal-links.tunler.refused.try_later', self::minutesToWait($response)),
            ),
            default => self::refusal(Tunler::SERVER, 'not_reached'),
        };
    }

    /**
     * The refusal at the field, with its words.
     */
    private static function refusal(string $field, string $reason): SignInRefused
    {
        return SignInRefused::at($field, __("journal-links.tunler.refused.{$reason}"));
    }

    /**
     * How many minutes the server wants to be left alone.
     */
    private static function minutesToWait(Response $response): int
    {
        return max(1, (int) ceil((int) $response->header('Retry-After') / 60));
    }
}
