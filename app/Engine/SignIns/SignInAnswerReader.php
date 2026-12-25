<?php

declare(strict_types=1);

namespace App\Engine\SignIns;

use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Exceptions\SignInRefused;
use SensitiveParameter;

/**
 * Puts the answers of a sign-in form together: what was typed, and the saved keys that were chosen in its place.
 */
final readonly class SignInAnswerReader
{
    public function __construct(private SavedKeyReader $savedKeys) {}

    /**
     * The answers by the name of their field, with the chosen keys of the owner.
     *
     * @param  array<string, string>  $typed
     * @param  array<string, string>  $chosen  what stands for each saved key, by its field
     * @param  string  $ownerId  whose saved keys may be chosen
     * @return SignInAnswers
     *
     * @throws SignInRefused when a chosen key is gone
     */
    public function read(#[SensitiveParameter] array $typed, array $chosen, string $ownerId): SignInAnswers
    {
        $keys = [];

        foreach ($chosen as $field => $token) {
            $keys[$field] = $this->savedKeys->valueOf($token, $ownerId)->getOrThrow(SignInRefused::keyGone($field));
        }

        return new SignInAnswers([...$typed, ...$keys]);
    }
}
