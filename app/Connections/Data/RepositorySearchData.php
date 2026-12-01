<?php

declare(strict_types=1);

namespace App\Connections\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the owner's search through an account found: its matches, or why the integration refused or failed it.
 */
#[TypeScript]
final class RepositorySearchData extends Data
{
    /**
     * @param  list<IntegrationRepositoryData>  $matches
     */
    public function __construct(
        #[DataCollectionOf(IntegrationRepositoryData::class)]
        public readonly array $matches,
        public readonly string|null $failure,
    ) {}

    /**
     * @param  list<IntegrationRepositoryData>  $matches
     */
    public static function found(array $matches): self
    {
        return new self($matches, null);
    }

    public static function failed(string $reason): self
    {
        return new self([], $reason);
    }
}
