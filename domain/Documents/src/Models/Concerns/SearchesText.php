<?php

declare(strict_types=1);

namespace Domain\Documents\Models\Concerns;

use App\Support\TextSearch;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The literal, case-blind search over a record's title, abstract and body that documents' revisions and reports share.
 *
 * @deprecated
 */
trait SearchesText
{
    /**
     * Only the rows whose title, abstract or body holds the words.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function matchingText(Builder $query, string $words): void
    {
        $query->where(fn (Builder $searchableColumns) => self::inAnyTextColumn($searchableColumns, $words));
    }

    /**
     * A short piece of the text around the first place the words appear: the body first, then the abstract, then
     * the title.
     */
    public function excerptFor(string $words): string
    {
        $term = trim($words);

        foreach ([
            $this->body,
            $this->abstract,
            $this->title,
        ] as $text) {
            $matchOffset = mb_stripos($text, $term);

            if ($matchOffset !== false) {
                return $this->excerptAt($text, $term, $matchOffset);
            }
        }

        return '';
    }

    /**
     * The rows whose title, abstract or body holds the words.
     *
     * @param  Builder<static>  $columns
     */
    private static function inAnyTextColumn(Builder $columns, string $words): void
    {
        $columns
            ->where(fn (Builder $title) => TextSearch::filter($title, 'title', $words))
            ->orWhere(fn (Builder $abstract) => TextSearch::filter($abstract, 'abstract', $words))
            ->orWhere(fn (Builder $body) => TextSearch::filter($body, 'body', $words));
    }

    private function excerptAt(string $text, string $term, int $matchOffset): string
    {
        $start = max(0, $matchOffset - 60);

        $length = mb_strlen($term) + 120;
        $excerpt = mb_substr($text, $start, $length);

        return ($start > 0 ? '…' : '').trim($excerpt).'…';
    }
}
