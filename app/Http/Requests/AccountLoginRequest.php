<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Drivers\Accounts\Models\AccountLogin;
use Override;

/**
 * A request about one provider login, such as the code pasted back to it.
 */
final class AccountLoginRequest extends RecordRequest
{
    /**
     * The login the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): AccountLogin
    {
        return AccountLogin::query()->findOrFail($this->recordId());
    }

    /**
     * The rules of the pasted code.
     *
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'code' => [
                'required',
                'string',
                'max:4000',
            ],
        ];
    }

    /**
     * The code the user pasted back.
     */
    public function code(): string
    {
        return $this->string('code')->trim()->toString();
    }

    /**
     * The route value that holds the login's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'login';
    }
}
