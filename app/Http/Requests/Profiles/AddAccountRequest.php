<?php

declare(strict_types=1);

namespace App\Http\Requests\Profiles;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner adds an account: the driver it is for, its name and the login pasted for it.
 */
final class AddAccountRequest extends FormRequest
{
    /**
     * The longest name an account takes.
     */
    public const int LABEL_LIMIT = 80;

    /**
     * The longest login a driver takes, a token or a key.
     */
    public const int LOGIN_LIMIT = 4096;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'driver' => ['required', 'string', 'max:64'],
            'label' => ['required', 'string', 'max:'.self::LABEL_LIMIT],
            'login' => ['required', 'string', 'max:'.self::LOGIN_LIMIT],
        ];
    }

    public function driver(): string
    {
        return $this->string('driver')->toString();
    }

    public function label(): string
    {
        return $this->string('label')->trim()->toString();
    }

    public function login(): string
    {
        return $this->string('login')->trim()->toString();
    }
}
