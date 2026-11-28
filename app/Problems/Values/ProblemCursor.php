<?php

declare(strict_types=1);

namespace App\Problems\Values;

use Illuminate\Http\Request;

/**
 * The last change the browser replayed, and the read key it matches the answer by.
 */
final readonly class ProblemCursor
{
    private const int READ_KEY_MAXIMUM = 64;

    public function __construct(public int $after, public string $readKey) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            max(0, $request->integer('transitionsAfter')),
            $request->string('transitionsReadKey')->limit(self::READ_KEY_MAXIMUM, '')->toString(),
        );
    }
}
