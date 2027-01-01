<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use Domain\Demos\Exceptions\DemoRefused;

/**
 * The one Dockerfile a demo may have: the pinned runtime, a copy of the project into /app and a command.
 */
final readonly class DemoDockerfile
{
    private const string COPY = 'COPY . /app';

    /**
     * The command of the file.
     *
     * @param  string  $contents
     * @return non-empty-list<string>
     *
     * @throws DemoRefused naming the first line that is not allowed
     */
    public static function commandOf(string $contents): array
    {
        $command = [];
        $step = 0;
        $lines = explode("\n", $contents);

        foreach ($lines as $index => $line) {
            $number = $index + 1;
            $text = trim($line);

            if (blank($text)) {
                continue;
            }

            if (str_starts_with($text, '#')) {
                self::assertPlainComment($text, $number);

                continue;
            }

            if ($step === 0) {
                self::assertExact($text, 'FROM '.DemoRuntime::IMAGE, $number, __('demos.dockerfile.from'));
            } elseif ($step === 1) {
                self::assertExact($text, self::COPY, $number, __('demos.dockerfile.copy'));
            } elseif ($step === 2) {
                $command = self::commandIn($text, $number);
            } else {
                throw DemoRefused::dockerfileLine($number, __('demos.dockerfile.more'));
            }

            $step++;
        }

        if ($command === []) {
            throw DemoRefused::dockerfileLine(count($lines), __('demos.dockerfile.missing'));
        }

        return $command;
    }

    /**
     * Refuses a comment that changes how Docker reads the file.
     */
    private static function assertPlainComment(string $text, int $number): void
    {
        $isDirective = preg_match('/^#\s*(syntax|escape|check)\s*=/i', $text) === 1;

        throw_if($isDirective, DemoRefused::dockerfileLine($number, __('demos.dockerfile.directive')));
    }

    /**
     * Refuses a line that is not the expected one.
     */
    private static function assertExact(string $text, string $expected, int $number, string $reason): void
    {
        throw_unless($text === $expected, DemoRefused::dockerfileLine($number, $reason));
    }

    /**
     * The words of a CMD line in its JSON form.
     *
     * @param  string  $text
     * @param  int  $number
     * @return non-empty-list<string>
     */
    private static function commandIn(string $text, int $number): array
    {
        $refusal = DemoRefused::dockerfileLine($number, __('demos.dockerfile.command'));

        throw_unless(str_starts_with($text, 'CMD '), $refusal);

        $words = json_decode(trim(substr($text, 4)), true);

        throw_unless(is_array($words) && array_is_list($words) && $words !== [], $refusal);
        throw_unless(array_all($words, is_string(?)), $refusal);

        return $words;
    }
}
