<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * The instructions of a Dockerfile.
 */
final readonly class DockerfileInstructions
{
    /**
     * Each instruction of a Dockerfile by the line it starts on, its continued lines joined.
     *
     * @param  string  $code
     * @return array<int, string>
     */
    public static function of(string $code): array
    {
        $instructions = [];
        $start = 0;
        $current = '';

        foreach (explode("\n", $code) as $index => $text) {
            if ($current === '') {
                $start = $index + 1;
            }

            $current .= ' '.rtrim(rtrim($text), '\\');

            if (! str_ends_with(rtrim($text), '\\')) {
                $instructions[$start] = trim($current);

                $current = '';
            }
        }

        return array_filter(
            $instructions,
            fn (string $instruction) => $instruction !== '' && ! str_starts_with($instruction, '#'),
        );
    }
}
