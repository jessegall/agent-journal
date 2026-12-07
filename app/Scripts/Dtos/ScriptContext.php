<?php

declare(strict_types=1);

namespace App\Scripts\Dtos;

use App\Actors\ActorReference;
use App\States\Dtos\WorkReference;
use Spatie\LaravelData\Dto;
use App\Support\Files\Dtos\WorkspaceReadReference;

final class ScriptContext extends Dto
{
    public function __construct(
        public readonly ActorReference $actor,
        public readonly WorkReference $work,
        public readonly ProfileRevisionReference $profile,
        public readonly string $trigger,
        public readonly WorkspaceReadReference $read,
    ) {}
}
