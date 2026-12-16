<?php

declare(strict_types=1);

namespace Tests\Fixtures\InlineArgumentsPlain;

/**
 * Calls over several lines whose arguments are calls: those with plain arguments stand inline, the others get a local.
 */
final class MenuBuilder
{
    private const string FIRST = 'first';

    public function __construct(private readonly string $href) {}

    public function plain(string $source): void
    {
        $this->append(
            $this->labelOf($source),
            self::keyOf($this->href, self::FIRST),
            strtolower($source),
        );
    }

    public function worked(string $source, string $text): void
    {
        $this->append(
            $this->labelOf(trim($text)),
            $source,
        );

        $this->append(
            $source,
            $this->labelOf($source.'!'),
        );

        $this->append(
            $source,
            $this->labelOf($source),
        );
    }

    private function append(string $label, string $key, string $extra = ''): void {}

    private function labelOf(string $source): string
    {
        return $source;
    }

    private static function keyOf(string $href, string $key): string
    {
        return $href.$key;
    }
}
