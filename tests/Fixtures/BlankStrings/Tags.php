<?php

declare(strict_types=1);

namespace Tests\Fixtures\BlankStrings;

use App\Engine\Options\Option;

/**
 * A shelf's tags: a mark removed from a text, a tag looked up by its key, an owner that may be missing and a title.
 */
final class Tags
{
    /**
     * @param  array<string, string>  $tags
     * @param  Option<string>  $owner
     */
    public function __construct(
        private readonly array $tags,
        private readonly Option $owner,
    ) {}

    public function plain(string $text): string
    {
        return str_replace('#', '', $text);
    }

    public function tag(string $key): string
    {
        $tag = $this->tags[$key] ?? '';

        return $tag === '' ? 'none' : $tag;
    }

    public function isOwned(): bool
    {
        return $this->owner->getOrElse('') !== '';
    }

    public function hasTitle(): bool
    {
        return $this->title() !== '';
    }

    /**
     * The shelf's title, read from its tags.
     */
    private function title(): string
    {
        return $this->tags['title'] ?? '';
    }
}
