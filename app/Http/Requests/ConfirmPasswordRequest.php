<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Passwords\KeptRequestCache;
use App\Http\Passwords\KeptRequestData;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Override;

/**
 * The answer of the password dialog: the password, and the id of the request that waits for it.
 */
#[Scoped]
final class ConfirmPasswordRequest extends FormRequest
{
    /**
     * The password must be the user's own; only a text is compared with it.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', 'string'],
            'password' => ['bail', 'required', 'string', 'current_password:web'],
        ];
    }

    /**
     * The words a wrong password is refused with.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        $wrongPassword = __('core.passwords.wrong');

        return [
            'password.current_password' => $wrongPassword,
            'password.required' => $wrongPassword,
            'password.string' => $wrongPassword,
        ];
    }

    /**
     * Takes the request that waits, which goes on once; none when it is not there for this user and session.
     *
     * @param  KeptRequestCache  $cache
     * @param  User  $user
     * @return Option<KeptRequestData>
     */
    public function takeFrom(KeptRequestCache $cache, User $user): Option
    {
        return $cache->take($this->string('id')->toString(), $user, $this->session());
    }
}
