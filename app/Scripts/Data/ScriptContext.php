<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\Projects\Data\WorkspaceReadReference;
use App\States\Data\WorkReference;
use App\Support\ActorReference;
use Spatie\LaravelData\Dto;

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
