<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Accounts\Data\SignInReceiptData;
use App\Accounts\Data\SignInReceiptInput;
use App\Accounts\Enums\SignInReceiptStatus;
use App\Accounts\Exceptions\SignInReceiptMalformed;
use App\Bus\Dtos\ReceiptResult;
use App\Http\Contracts\LiveSubject;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Accounts\SignInReceiptRequest;
use App\Http\Resolvers\CallerReceiptResolver;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Shell\Dtos\Support\CallerRequestSelection;
use App\Shell\Enums\ReceiptStatus;
use App\Shell\Models\ShellReceipt;
use App\Shell\ReceiptCallerFinder;
use App\Support\Data\RecordIdentity;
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
        private readonly ReceiptCallerFinder $callers,
    ) {}

    protected function resolveValue(): SignInReceiptData|null
    {
        if ($this->request->receiptKey() === null) {
            return null;
        }

        $fields = $this->request->receiptFields();
        $input = SignInReceiptInput::validateAndCreate($fields);

        return $this->of($input);
    }

    public function liveSubject(): string|null
    {
        return $this->request->receiptKey();
    }

    private function of(SignInReceiptInput $input): SignInReceiptData
    {
        $replies = $this->resultFor($input);

        if (! $this->hasReplies($replies)) {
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
        $identity = $receipt->result;

        if (! $this->isRecordIdentity($identity)) {
            throw SignInReceiptMalformed::withoutAttempt();
        }

        $found = SignInAttemptResolver::option($identity->id)->resolve();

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
        );
    }

    /**
     * @phpstan-assert-if-true RecordIdentity $identity
     */
    private function isRecordIdentity(mixed $identity): bool
    {
        return $identity instanceof RecordIdentity;
    }

    /**
     * @param  array<array-key, mixed>  $replies
     *
     * @phpstan-assert-if-true !array{} $replies
     */
    private function hasReplies(array $replies): bool
    {
        return $replies !== [];
    }

    /**
     * @return list<ReceiptResult>
     */
    private function resultFor(SignInReceiptInput $input): array
    {
        $command = $input->command();
        $requestKey = $input->key;
        $target = $input->target();
        $caller = $this->callers->forCommand($command, $this->callers->current()->actor);
        $selection = new CallerRequestSelection($caller, $command, $requestKey);
        $stored = CallerReceiptResolver::of($selection)->resolve();
        $found = $stored->filter(static fn (ShellReceipt $receipt) => $receipt->isForTarget($target));

        if ($found->isEmpty()) {
            return [];
        }

        $receipt = $found->get();

        return [new ReceiptResult(
            $receipt->status,
            $receipt->result?->reply(),
            (string) $receipt->refusal_code,
            (string) $receipt->refusal_message,
            $receipt->isExpired(),
        )];
    }
}
