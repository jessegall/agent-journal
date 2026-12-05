<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use Illuminate\Http\Request;
use Spatie\LaravelData\Dto;

/**
 * The last change the browser replayed, and the read key it matches the answer by.
 */
final class ProblemCursor extends Dto
{
    private const int READ_KEY_MAXIMUM = 64;

    public function __construct(public readonly int $after, public readonly string $readKey) {}

    public static function fromRequest(Request $request): self
    {
        $after = max(0, $request->integer('transitionsAfter'));
        $readKey = $request->string('transitionsReadKey')->limit(self::READ_KEY_MAXIMUM, '')->toString();

        return new self(
            $after,
            $readKey,
        );
    }
}
