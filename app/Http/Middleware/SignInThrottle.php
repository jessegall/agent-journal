<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Actors\CurrentActor;
use App\Http\Pages\Login\Data\PendingSignInData;
use App\Http\Requests\OptionalInput;
use App\Models\User;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits how often somebody can guess in a minute: the password of one email and all passwords from one address, the
 * password of one email from all addresses together, and the two-step code or the password typed again of one user from any
 * address.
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
     * The guesses a minute at the password of one email from all addresses together: far more than its owner makes, so only
     * somebody with many addresses meets it.
     */
    private const int GUESSES_PER_EMAIL = 100;

    /**
     * How long, in seconds, a guess counts.
     */
    private const int MINUTE = 60;

    public function __construct(
        private RateLimiter $limiter,
        private CurrentActor $current,
    ) {}

    /**
     * Lets the guess through, or refuses it with a note when there were too many.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @param  string  $field  email for a guess at a password, code for one at a two-step code, password for one typed again
     * @param  string  $noteField  the field of the form the refusal stands under
     * @return Response
     */
    public function handle(Request $request, Closure $next, string $field, string $noteField): Response
    {
        $address = (string) $request->ip();

        $this->count("sign-in-address:{$address}", self::GUESSES_PER_ADDRESS, $noteField);

        if ($field === 'email') {
            $this->count(
                'sign-in-every-address:'.hash('sha256', self::emailOf($request)),
                self::GUESSES_PER_EMAIL,
                $noteField,
            );
        }

        $this->count("sign-in-{$field}:".$this->guessedUserOf($request, $field), self::GUESSES_PER_MINUTE, $noteField);

        return $next($request);
    }

    /**
     * Whose password or code is guessed: the email with the address it is sent from, the signed-in user, or the user whose
     * password matched.
     */
    private function guessedUserOf(Request $request, string $field): string
    {
        if ($field === 'email') {
            return hash('sha256', self::emailOf($request)."|{$request->ip()}");
        }

        if ($field === 'password') {
            $user = User::ofActor($this->current->actor());

            return $user->actorId();
        }

        return PendingSignInData::fromSession($request->session())
            ->map(static fn (PendingSignInData $pending): string => $pending->userId)
            ->getOrElse((string) $request->ip());
    }

    /**
     * The email the form was sent with, in small letters; blank without one.
     */
    private static function emailOf(Request $request): string
    {
        $email = OptionalInput::stringOf($request, 'email')->getOrElse('');

        return Str::lower(trim($email));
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
