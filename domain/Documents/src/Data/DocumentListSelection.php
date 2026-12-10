<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Mcp\Support\McpReadContinuation;
use App\Support\Reads\Dtos\PageSize;
use Domain\Documents\Enums\AttentionFilter;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which documents or reports a list shows: by attention and by words in their text, newest first, a page at a time
 * after a cursor so rows added while paging are neither repeated nor skipped.
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentListSelection extends Data
{
    public function __construct(
        public readonly AttentionFilter $attention = AttentionFilter::Active,
        #[Min(1)]
        public readonly int $page = 1,
        #[Min(1), Max(100)]
        public readonly int $perPage = 50,
        #[Max(200)]
        public readonly string|null $query = null,
        public readonly bool $revisions = false,
        public readonly string|null $after = null,
    ) {}

    public function searches(): bool
    {
        return $this->searchWords()->isDefined();
    }

    /**
     * The words searched for; none when no words were given.
     *
     * @return Option<string>
     */
    public function searchWords(): Option
    {
        /**
         * @var Option<string> $words
         */
        $words = Option::fromValue($this->query);

        return $words->filter(fn (string $words) => trim($words) !== '');
    }

    public function pageSize(): PageSize
    {
        return PageSize::of($this->perPage);
    }

    public static function filters(McpReadContinuation $position, AttentionFilter $attention): self
    {
        return self::from([
            'attention' => $attention,
            'query' => $position->filters['search'],
            'page' => $position->offset,
            'perPage' => 8,
        ]);
    }
}
