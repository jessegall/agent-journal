<?php

declare(strict_types=1);

namespace App\Http\Accounts;

use App\Accounts\Data\SignInReceiptData;
use App\Accounts\Data\SignInReceiptInput;
use App\Accounts\Enums\SignInReceiptStatus;
use App\Bus\Dtos\ReceiptResult;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Shell\Enums\ReceiptStatus;
use App\Support\Data\RecordIdentity;

/**
 * Notifies the owner what became of a sign-in start under its request key. It reads only the owner's receipt of that
 * start for that driver or account, and names the attempt only while the owner may still read it.
 */
final readonly class SignInReceiptQuery
{
    public function __construct(

        private CallerReceiptReader $receipts,

    ) {}

    public function of(SignInReceiptInput $input): SignInReceiptData
    {
        $replies = $this->receipts->resultFor($input->command(), $input->key, $input->target());

        if ($replies === []) {
            return SignInReceiptData::without(SignInReceiptStatus::Unknown);
        }

        $receipt = $replies[0];
        $state = $receipt->isExpired ? ReceiptStatus::Expired : $receipt->status;

        return match ($state) {
            ReceiptStatus::Completed => $this->started($receipt),
            ReceiptStatus::Refused => SignInReceiptData::without(SignInReceiptStatus::Refused, $receipt->refusalMessage),
            ReceiptStatus::Taken => SignInReceiptData::without(SignInReceiptStatus::Pending),
            ReceiptStatus::Expired => SignInReceiptData::without(SignInReceiptStatus::Expired),
        };
    }

    private function started(ReceiptResult $receipt): SignInReceiptData
    {
        $attemptId = $this->attemptId($receipt);
        $found = SignInAttemptResolver::option($attemptId)->resolve();

        if ($found->isEmpty()) {
            return SignInReceiptData::without(SignInReceiptStatus::Unknown);
        }

        $attempt = $found->get();

        return new SignInReceiptData(
            SignInReceiptStatus::Started,
            $attempt->id,
            $attempt->type,
            $attempt->result_account_id,
            $attempt->method,
            $attempt->status,
            null,
        );
    }

    private function attemptId(ReceiptResult $receipt): string
    {
        if ($receipt->fields === []) {
            return $receipt->result;
        }

        $attempt = RecordIdentity::from($receipt->fields);

        return $attempt->id;
    }
}
