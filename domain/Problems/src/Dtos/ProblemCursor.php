<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use Illuminate\Http\Request;
use Spatie\LaravelData\Dto;

/**
 * The last change the browser replayed.
 *
 * @deprecated
 */
final class ProblemCursor extends Dto
{
    public function __construct(public readonly int $after) {}

    public static function fromRequest(Request $request): self
    {
        $after = max(0, $request->integer('transitionsAfter'));

        return new self(
            $after,
        );
    }
}
