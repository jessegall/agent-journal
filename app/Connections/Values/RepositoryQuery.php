<?php

declare(strict_types=1);

namespace App\Connections\Values;

/**
 * What the owner searches for in the Link a project window: the account to search through and the words, both
 * empty until the owner chose an account and typed.
 */
final readonly class RepositoryQuery
{
    public function __construct(public string $accountId, public string $words) {}

    /**
     * No search: a page that shows the window's other parts asks for no repositories.
     */
    public static function none(): self
    {
        return new self('', '');
    }

    public function isAsked(): bool
    {
        return $this->accountId !== '' && trim($this->words) !== '';
    }
}
