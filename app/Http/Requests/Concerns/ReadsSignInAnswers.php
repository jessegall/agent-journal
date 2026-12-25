<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Exceptions\SignInRefused;
use App\Engine\SignIns\SignInAnswerReader;

/**
 * Reads what a sign-in form sends: what was typed at each field, and what stands for the saved keys that were chosen.
 */
trait ReadsSignInAnswers
{
    /**
     * What the fields may hold; the service checks what they are.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'answers' => ['array'],
            'answers.*' => ['nullable', 'string', 'max:8000'],
            'keys' => ['array'],
            'keys.*' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * The answers, with the saved keys of the owner in place of what stands for them.
     *
     * @param  SignInAnswerReader  $reader
     * @param  string  $ownerId
     * @return SignInAnswers
     *
     * @throws SignInRefused when a chosen key is gone
     */
    public function answers(SignInAnswerReader $reader, string $ownerId): SignInAnswers
    {
        return $reader->read($this->textsOf('answers'), $this->textsOf('keys'), $ownerId);
    }

    /**
     * The texts under the key by the name of their field, without the fields that were left empty.
     *
     * @param  string  $key
     * @return array<string, string>
     */
    private function textsOf(string $key): array
    {
        return array_filter($this->array($key), is_string(...));
    }
}
