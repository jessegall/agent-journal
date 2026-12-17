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

final class Builder
{
    /**
     * @param  class-string  $class
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function build(string $class, array $values): array
    {
        return $values;
    }
}

final class Shipper
{
    public function __construct(private Builder $builder) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function build(): array
    {
        $values = [
            'weight' => 3,
        ];

        return [
            $this->builder->build(Crate::class, $values),
            $this->builder->build(Box::class, ['mass' => 4]),
        ];
    }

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
