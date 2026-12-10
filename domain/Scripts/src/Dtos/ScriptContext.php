<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\States\Dtos\WorkReference;
use App\Deprecated\Support\Files\Dtos\WorkspaceReadReference;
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
