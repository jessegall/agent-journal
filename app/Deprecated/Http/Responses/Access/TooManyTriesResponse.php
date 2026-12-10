<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Responses\Access;

use App\Deprecated\Http\Pages\Login\LoginPage;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\LockoutResponse;

/**
 * Fortify's answer to a sign-in after too many wrong tries: a refusal under its own field, so the page shows it apart
 * from an email and password that did not match and keeps Sign in off.
 *
 * @deprecated
 */
final readonly class TooManyTriesResponse implements LockoutResponse
{
    /**
     * The field the refusal is shown under.
     */
    public const string FIELD = 'tries';

    /**
     * @param  Request  $request
     *
     * @throws ValidationException
     */
    public function toResponse($request): never
    {
        throw ValidationException::withMessages([self::FIELD => LoginPage::THROTTLED_NOTE])->status(429);
    }
}
