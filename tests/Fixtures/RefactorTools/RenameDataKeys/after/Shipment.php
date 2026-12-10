<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameDataKeys;

final class Crate
{
    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function from(array $values): array
    {
        return $values;
    }
}

final class Box
{
    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function from(array $values): array
    {
        return $values;
    }
}

final class Shipper
{
    /**
     * @return list<array<string, mixed>>
     */
    public function pack(): array
    {
        return [
            Crate::from(['weight' => 1, 'color' => 'red']),
            Box::from(['mass' => 2]),
        ];
    }
}
