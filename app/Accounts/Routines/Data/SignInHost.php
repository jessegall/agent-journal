<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Docker\Dtos\ContainerState;
use App\Drivers\Routines\Data\ContainerReference;
use Spatie\LaravelData\Data;

final class SignInHost extends Data implements RoutineData
{
    public function __construct(
        public readonly ContainerReference|null $container,
        public readonly bool $isCreated,
    ) {}

    public static function missing(): self
    {
        return self::make(null, false);
    }

    public static function found(ContainerReference $container, ContainerState $state): self
    {
        return self::make($container, $state->isCreatedOnly());
    }

    private static function make(ContainerReference|null $container, bool $isCreated): self
    {
        return self::from(['container' => $container, 'isCreated' => $isCreated]);
    }
}
