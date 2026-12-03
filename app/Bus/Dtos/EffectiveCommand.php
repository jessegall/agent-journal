<?php

declare(strict_types=1);

namespace App\Bus\Dtos;

use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\Command;
use App\States\Engine\Enums\CommandAdmissionStage;
use App\States\Engine\Enums\CommandEffectType;
use Spatie\LaravelData\Dto;

final class EffectiveCommand extends Dto
{
    /**
     * @param  Command<mixed>  $command
     */
    public function __construct(
        public readonly Command $command,
        public readonly CommandEffectType $effect,
        public readonly Authorize|null $authorize,
        public readonly CommandAdmissionStage $stage,
    ) {}
}
