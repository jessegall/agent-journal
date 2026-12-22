<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A page that may follow a sign-in: its address names the one this tab started.
 */
#[Scoped]
final class FollowedAccountLoginRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * The name of the sign-in's id in the address.
     */
    public const string LOGIN = 'login';

    /**
     * The id of the sign-in the address names; none without one.
     *
     * @return Option<string>
     */
    public function loginId(): Option
    {
        return $this->optionalString(self::LOGIN);
    }

    /**
     * The address holds nothing to validate: an unknown id follows nothing.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
