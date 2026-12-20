<?php

declare(strict_types=1);

namespace App\Engine\Secrets\Concerns;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Secrets\Dto\PendingCode;

/**
 * Gives a model a one-time code made from its id and its code_expires_at time with the application key, so the code
 * is never stored; only its digest is kept, in code_digest.
 */
trait HoldsOneTimeCode
{
    /**
     * The length of a code: short enough to read, and far too long to guess in the minutes it is open.
     */
    private const int CODE_LENGTH = 12;

    /**
     * The code the user enters while the model waits on it; none once it no longer waits.
     *
     * @return Option<string>
     */
    public function oneTimeCode(): Option
    {
        if (! $this->isWaitingOnCode()) {
            return None::create();
        }

        return Some::create($this->codeValue());
    }

    /**
     * The code the record gave out, as one value that says whether it may still be shown and used.
     */
    public function pendingCode(): PendingCode
    {
        return new PendingCode($this->code_digest, $this->code_expires_at);
    }

    /**
     * The digest kept in place of a code.
     */
    public static function digestOf(string $code): string
    {
        return hash('sha256', $code);
    }

    /**
     * The line a user runs on their own machine: it fetches the script at the address and runs it.
     */
    public static function scriptCommand(string $address): string
    {
        return 'curl -fsSL "'.$address.'" | sh';
    }

    /**
     * Whether the model still waits on its code and the code is open.
     */
    abstract protected function isWaitingOnCode(): bool;

    /**
     * The code: made from the id and the expiry time with the application key.
     */
    private function codeValue(): string
    {
        $source = "{$this->id}|{$this->code_expires_at->getTimestamp()}";

        $digest = hash_hmac('sha256', $source, (string) config('app.key'));

        return substr($digest, 0, self::CODE_LENGTH);
    }

    /**
     * Whether the code is the open code the record gave out.
     */
    private function hasDigestOf(string $code): bool
    {
        return $this->pendingCode()->accepts($code);
    }
}
