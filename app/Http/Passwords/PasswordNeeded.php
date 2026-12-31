<?php

declare(strict_types=1);

namespace App\Http\Passwords;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stops a request that needs the password first, with the question the browser puts to the user.
 */
final class PasswordNeeded extends HttpResponseException
{
    /**
     * The header of an answer about the password, which the answer of the action itself has not.
     */
    public const string HEADER = 'Journal-Password';

    /**
     * The value of the header on an answer that asks for the password.
     */
    private const string NEEDED = 'needed';

    /**
     * Stops the request with the question.
     */
    public static function with(PasswordQuestionData $question): self
    {
        $headers = [
            self::HEADER => self::NEEDED,
            'Cache-Control' => 'no-store, private',
        ];

        return new self(new JsonResponse($question->toArray(), Response::HTTP_LOCKED, $headers));
    }
}
