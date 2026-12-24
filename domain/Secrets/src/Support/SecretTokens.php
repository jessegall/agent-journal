<?php

declare(strict_types=1);

namespace Domain\Secrets\Support;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Contracts\LineTokenSource;
use Domain\Secrets\Models\Secret;
use Override;

/**
 * Finds the tokens of secrets in a text.
 */
final readonly class SecretTokens implements LineTokenSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tokensIn(string $text): array
    {
        $start = RecordReference::to(Secret::class, '')->toText();

        preg_match_all("/\[\[({$start}[0-9a-z]{26})]]/", $text, $found);

        return array_combine($found[0], $found[1]);
    }
}
