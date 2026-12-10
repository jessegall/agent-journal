<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Domain\Scripts\Enums\ScriptRunStatus;
use Domain\Scripts\Models\ScriptRun;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Domain\Scripts\Data\ScriptStepData;

/**
 * A script run as its actor and the editors read it: the profile revision it runs, where it stands, the line it
 * waits on, what it told the actor and the steps it recorded. Reading it changes nothing.
 *
 * @deprecated
 */
#[TypeScript]
final class ScriptRunData extends Data
{
    /**
     * @param  list<ScriptStepData>  $steps
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[MapInputName('profileKey')]
        public readonly string $profile,
        #[MapInputName('profileRevision')]
        public readonly int $revision,
        public readonly ScriptRunStatus $status,
        #[MapInputName('cursor')]
        public readonly int $line,
        public readonly string|null $message,
        #[MapInputName('results')]
        #[DataCollectionOf(ScriptStepData::class)]
        public readonly array $steps,
    ) {}

    /**
     * The run as its Resource gives it, with the steps it recorded.
     */
    public static function fromScriptRun(ScriptRun $run): self
    {
        return self::from([...$run->asResource()->toArray(), 'results' => $run->results]);
    }
}
