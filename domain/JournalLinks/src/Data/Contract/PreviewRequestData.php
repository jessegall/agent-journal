<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data\Contract;

use App\Engine\Data\CommandData;
use Domain\JournalLinks\Support\ContractVersion;
use Domain\JournalLinks\Support\LinkSecret;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What a journal gives to see which chat an invite opens before it joins: only the code.
 */
final class PreviewRequestData extends CommandData
{
    /**
     * @param  string  $code
     * @param  list<int>  $speaks
     */
    public function __construct(
        #[SensitiveParameter]
        #[Regex('/^'.LinkSecret::PATTERN.'$/D')]
        public readonly string $code,
        public readonly array $speaks = ContractVersion::SPOKEN,
    ) {}

    /**
     * The request for the invite with the code.
     */
    public static function new(#[SensitiveParameter] string $code): static
    {
        return self::validateAndCreate(['code' => $code]);
    }
}
