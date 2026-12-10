<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Profiles;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner gives the account the route names a new name; the account's own rules check the name itself.
 *
 * @deprecated
 */
#[Scoped]
final class RenameAccountRequest extends FormRequest
{
    /**
     * The longest name an account takes.
     */
    public const int LABEL_LIMIT = 80;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'label' => [
                'required',
                'string',
                'max:'.self::LABEL_LIMIT,
            ],
        ];
    }

    /**
     * The field is the account's name on screen, so a refusal names it that way.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['label' => 'name'];
    }

    public function accountId(): string
    {
        return (string) $this->route('account');
    }

    public function label(): string
    {
        return $this->string('label')->toString();
    }
}
