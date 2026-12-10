<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\EmptyDefaults;

use Illuminate\Http\Request;
use PhpOption\None;

final class ReadStep
{
    public function title(object $step): string
    {
        return $step->title ?? '';
    }

    /**
     * @param  array<string, mixed>  $outcome
     */
    public function isSucceeded(array $outcome): bool
    {
        return $outcome['success'] ?? true;
    }

    /**
     * @param  array<string, mixed>  $outcome
     */
    public function code(array $outcome): int
    {
        return $outcome['exit_code'] ?? 0;
    }

    public function pending(object $step): object
    {
        return $step->pending ?? None::create();
    }

    public function query(Request $request): string
    {
        return $request->query('search') ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    public function decoded(string $json): array
    {
        $external = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return $external['annotations'] ?? [];
    }
}
