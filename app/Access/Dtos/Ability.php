<?php

declare(strict_types=1);

namespace App\Access\Dtos;

use App\Agents\Enums\AccessType;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Dto;

/**
 * An access the Gate is asked for on a model, such as reading accounts: whoever acts holds it or not.
 */
final class Ability extends Dto
{
    /**
     * @param  class-string<Model>  $model
     */
    public function __construct(
        public readonly AccessType $access,
        public readonly string $model,
    ) {}

    public function isAllowedBy(Gate $gate): bool
    {
        return $gate->allows($this->access->ability(), $this->model);
    }

    /**
     * The route middleware that refuses an actor without the ability.
     */
    public function middleware(): string
    {
        return "can:{$this->access->ability()},{$this->model}";
    }
}
