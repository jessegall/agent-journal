<?php

declare(strict_types=1);

namespace Tests\Fixtures\RawTexts;

/**
 * Lines of the output of a program, which the code matches or shows as they are.
 */
final class ProgramOutput
{
    private const string TOO_LARGE = 'cURL error 63:';

    public function exitLine(int $code): string
    {
        return "exit {$code}";
    }
}
