<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CreateScriptRunRecord;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Data\CreateScriptRunRecordData;
use Domain\Scripts\Models\Script;

final readonly class CreateScriptRunRecordCommand extends ScriptCommand
{
    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
        public string $revisionId,
        #[Target(Actor::class)]
        public string $actorId,
        public CreateScriptRunRecordData $data,
    ) {}
}
