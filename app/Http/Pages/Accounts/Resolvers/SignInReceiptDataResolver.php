<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Accounts\Data\SignInReceiptData;
use App\Accounts\Data\SignInReceiptInput;
use App\Http\Accounts\SignInReceiptQuery;
use App\Http\Contracts\LiveSubject;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Accounts\SignInReceiptRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * What became of the sign-in start the address follows, read for the owner's own start only; none while it follows
 * none. It is read again only when that start's receipt changes.
 *
 * @extends PageDataResolver<SignInReceiptData|null>
 */
#[Scoped]
final class SignInReceiptDataResolver extends PageDataResolver implements LiveSubject
{
    public function __construct(
        private readonly SignInReceiptRequest $request,
        private readonly SignInReceiptQuery $receipts,
    ) {}

    protected function resolveValue(): SignInReceiptData|null
    {
        if ($this->request->receiptKey() === null) {
            return null;
        }

        $fields = $this->request->receiptFields();
        $input = SignInReceiptInput::validateAndCreate($fields);

        return $this->receipts->of($input);
    }

    public function liveSubject(): string|null
    {
        return $this->request->receiptKey();
    }
}
