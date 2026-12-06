<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class RequestDescription
{
    /**
     * @var array<string|int, mixed>
     */
    public array $input;

    /**
     * @param  array<string|int, mixed>  $input
     */
    public function __construct(public RoutineType $type, array $input)
    {
        $this->input = RoutinePayload::canonical($input);
    }

    /**
     * @return array{type: string, version: int, input: array<string|int, mixed>}
     */
    public function fields(): array
    {
        return [
            'type' => $this->type->name,
            'version' => $this->type->version,
            'input' => $this->input,
        ];
    }
}
