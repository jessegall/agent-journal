<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Accounts;

use App\Deprecated\Http\Contracts\LiveSubject;
use App\Deprecated\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The sign-in start a page follows, named in its address while the start's own reply is lost: its request key and
 * the driver a new account's start names or the account a renewal names.
 *
 * @deprecated
 */
#[Scoped]
final class SignInReceiptRequest extends FormRequest implements LiveSubject
{
    use ParsesOptionalInput;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'receiptKey' => [
                'nullable',
                'string',
                'max:128',
            ],
            'receiptDriver' => [
                'nullable',
                'string',
                'max:64',
            ],
            'receiptAccount' => [
                'nullable',
                'string',
                'max:64',
            ],
        ];
    }

    public function receiptKey(): string|null
    {
        return $this->optionalString('receiptKey');
    }

    /**
     * The sign-in start the page follows, by its request key; none while it follows none.
     */
    public function liveSubject(): string|null
    {
        return $this->receiptKey();
    }

    /**
     * The followed start as SignInReceiptInput's fields, only those the address names.
     *
     * @return array<string, string>
     */
    public function receiptFields(): array
    {
        $fields = [
            'key' => $this->receiptKey(),
            'driver' => $this->optionalString('receiptDriver'),
            'account' => $this->optionalString('receiptAccount'),
        ];

        return array_filter($fields, is_string(...));
    }
}
