<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use Domain\Profiles\Enums\ProfileRunStatus;
use Domain\Profiles\Models\ProfileRun;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Domain\Profiles\Data\ProfileStepData;

/**
 * A profile run as its actor and the editors read it: the profile revision it runs, where it stands, the line it
 * waits on, what it told the actor and the steps it recorded. Reading it changes nothing.
 */
#[TypeScript]
final class ProfileRunData extends Data
{
    /**
     * @param  list<ProfileStepData>  $steps
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[MapInputName('profileKey')]
        public readonly string $profile,
        #[MapInputName('profileRevision')]
        public readonly int $revision,
        public readonly ProfileRunStatus $status,
        #[MapInputName('cursor')]
        public readonly int $line,
        public readonly string|null $message,
        #[MapInputName('results')]
        #[DataCollectionOf(ProfileStepData::class)]
        public readonly array $steps,
    ) {}

    /**
     * The run as its Resource gives it, with the steps it recorded.
     */
    public static function fromProfileRun(ProfileRun $run): self
    {
        return self::from([...$run->asResource()->toArray(), 'results' => $run->results]);
    }
}
