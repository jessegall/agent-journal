<?php

declare(strict_types=1);

namespace Domain\Secrets\Support;

use App\Engine\Records\RecordReference;
use Domain\Secrets\Models\Secret;

/**
 * Finds the tokens of secrets in a text.
 */
final readonly class SecretTokenReader
{
    /**
     * The id of the secret of each token in the text, by the token.
     *
     * @param  string  $text
     * @return array<string, string>
     */
    public function tokensIn(string $text): array
    {
        $start = RecordReference::to(Secret::class, '')->toText();

        preg_match_all("/\[\[({$start}[0-9a-z]{26})]]/", $text, $found);

        return array_combine($found[0], $found[1]);
    }
}
