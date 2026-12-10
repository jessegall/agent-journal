<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use App\Actors\ActorReference;
use App\States\Dtos\WorkReference;
use App\Support\Files\Dtos\WorkspaceReadReference;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ScriptContext extends Dto
{
    public function __construct(
        public readonly ActorReference $actor,
        public readonly WorkReference $work,
        public readonly string $trigger,
        public readonly WorkspaceReadReference $read,
    ) {}
}
