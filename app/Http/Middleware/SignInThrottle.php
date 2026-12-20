<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Pages\Login\Data\PendingSignInData;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits how often somebody can guess in a minute: the password of one email and all passwords from one address, and
 * the two-step code of one user from any address.
 */
final readonly class SignInThrottle
{
    /**
     * The guesses a minute at the password of one email from one address, or at the code of one user.
     */
    private const int GUESSES_PER_MINUTE = 5;

    /**
     * The guesses a minute at passwords from one address, whatever the email.
     */
    private const int GUESSES_PER_ADDRESS = 20;

    /**
     * How long, in seconds, a guess counts.
     */
    private const int MINUTE = 60;

    public function __construct(private RateLimiter $limiter) {}

    /**
     * Lets the guess through, or refuses it with a note when there were too many.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @param  string  $field  email for a guess at a password, code for one at a two-step code
     * @param  string  $noteField  the field of the form the refusal stands under
     * @return Response
     */
    public function handle(Request $request, Closure $next, string $field, string $noteField): Response
    {
        $address = (string) $request->ip();

        $this->count("sign-in-address:{$address}", self::GUESSES_PER_ADDRESS, $noteField);
        $this->count("sign-in-{$field}:".$this->guessedUserOf($request, $field), self::GUESSES_PER_MINUTE, $noteField);

        return $next($request);
    }

    /**
     * Whose password or code is guessed: the email with the address it is sent from, or the user whose password matched.
     */
    private function guessedUserOf(Request $request, string $field): string
    {
        $email = Str::lower($request->string('email')->trim()->toString());

        if ($field === 'email') {
            return hash('sha256', "{$email}|{$request->ip()}");
        }

        return PendingSignInData::fromSession($request->session())
            ->map(static fn (PendingSignInData $pending): string => $pending->userId)
            ->getOrElse((string) $request->ip());
    }

    /**
     * Counts one guess under the name, refused once the minute holds its limit.
     */
    private function count(string $name, int $perMinute, string $noteField): void
    {
        if ($this->limiter->tooManyAttempts($name, $perMinute)) {
            throw ValidationException::withMessages([$noteField => __('core.pages.login.throttled_note')]);
        }

        $this->limiter->hit($name, self::MINUTE);
    }
}
