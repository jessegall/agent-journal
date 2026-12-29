<?php

declare(strict_types=1);

namespace Domain\Artifacts\Release;

/**
 * One file of a public copy, with every word it sends out.
 */
final readonly class ReleaseFile
{
    /**
     * @param  string  $html
     * @param  list<array{where: string, words: string}>  $words
     */
    public function __construct(public string $html, public array $words) {}

    /**
     * Whether the other file holds the same HTML, whatever words it sends out.
     */
    public function hasSameHtml(self $other): bool
    {
        return $this->html === $other->html;
    }
}
