<?php

declare(strict_types=1);

namespace Tests\Fixtures\ValueRules;

final class RuledRequest
{
    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['name' => ['max:10']];
    }
}
