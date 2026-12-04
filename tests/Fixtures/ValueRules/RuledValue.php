<?php

declare(strict_types=1);

namespace Tests\Fixtures\ValueRules;

use Spatie\LaravelData\Data;

final class RuledValue extends Data
{
    public function __construct(public readonly string $name) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['name' => ['max:10']];
    }
}
