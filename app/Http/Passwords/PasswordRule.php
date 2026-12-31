<?php

declare(strict_types=1);

namespace App\Http\Passwords;

use App\Engine\Bus\Attributes\PasswordRequired;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Decides which requests need the user's password, and stops one that has not got it yet.
 */
#[Scoped]
final readonly class PasswordRule
{
    /**
     * The attribute of a request that was confirmed; nothing a browser sends ends up among the attributes.
     */
    private const string CONFIRMED = 'password-confirmed';

    public function __construct(
        private PasswordMarks $marks,
        private KeptRequestCache $kept,
        private Guard $guard,
    ) {}

    /**
     * Marks the request as confirmed with the password.
     */
    public static function confirm(Request $request): void
    {
        $request->attributes->set(self::CONFIRMED, true);
    }

    /**
     * Stops a request that is not confirmed yet, with the action its form names, or else its route.
     *
     * @param  Request  $request
     * @param  Option<FormRequest>  $form
     * @param  Option<string>  $actionKey
     */
    public function assertConfirmed(
        Request $request,
        Option $form = new None(),
        Option $actionKey = new None(),
    ): void {
        $action = $form->flatMap($this->marks->actionOf(...))
            ->orElse($actionKey->map(self::nameUnder(...)))
            ->getOrThrow(RequestUnkeepable::unnamed($request));

        $this->stopUnconfirmed($request, $action);
    }

    /**
     * Stops a request for a command that needs the password and is not confirmed yet.
     */
    public function assertCommandConfirmed(Request $request, Command $command): void
    {
        foreach ($this->marks->markOf($command::class) as $mark) {
            $this->stopUnconfirmed($request, $mark->confirmedAction());
        }
    }

    /**
     * Keeps the request and asks for the password, unless it was confirmed.
     */
    private function stopUnconfirmed(Request $request, string $action): void
    {
        $user = $this->userOf($request);

        if ($request->attributes->get(self::CONFIRMED) === true) {
            return;
        }

        if ($request->isMethodSafe()) {
            throw RequestUnkeepable::read($request);
        }

        if ($request->allFiles() !== []) {
            throw RequestUnkeepable::withFiles($request);
        }

        $keptId = $this->kept->keep(KeptRequestData::of($request, $user));

        throw PasswordNeeded::with(PasswordQuestionData::about($keptId, $action));
    }

    /**
     * The user signed in to the browser that sent the request; an agent or a program, which has no password, is refused.
     */
    private function userOf(Request $request): User
    {
        $user = $this->guard->user();

        if (! $user instanceof User || ! $request->hasSession() || $request->bearerToken() !== null) {
            throw new AccessDeniedHttpException();
        }

        return $user;
    }

    /**
     * The name of the action the key stands for.
     */
    private static function nameUnder(string $actionKey): string
    {
        return new PasswordRequired($actionKey)->confirmedAction();
    }
}
