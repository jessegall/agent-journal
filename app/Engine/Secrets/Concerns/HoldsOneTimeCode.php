<?php

declare(strict_types=1);

namespace App\Engine\Secrets\Concerns;

use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Gives a model a one-time code made from its id and its code_expires_at time with the application key, so the code
 * is never stored; only its digest is kept, in code_digest.
 */
trait HoldsOneTimeCode
{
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
     * The digest kept in place of a code.
     */
    public static function digestOf(string $code): string
    {
        return hash('sha256', $code);
    }

    /**
     * Whether the model still waits on its code and the code has not run out.
     */
    abstract protected function isWaitingOnCode(): bool;

    /**
     * The code: made from the id and the expiry time with the application key.
     */
    private function codeValue(): string
    {
        $source = "{$this->id}|{$this->code_expires_at->getTimestamp()}";

        return hash_hmac('sha256', $source, (string) config('app.key'));
    }

    /**
     * Whether the kept digest is the digest of the code.
     */
    private function hasDigestOf(string $code): bool
    {
        foreach ($this->code_digest as $digest) {
            return hash_equals($digest, self::digestOf($code));
        }

        return false;
    }
}
