<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile revision retirement as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProfileRevisionRetirementResource extends Resource
{
    use IncludesRecordMetadata;

    public function __construct(
        public readonly StartProfileKey $profileKey,
        public readonly int $profileRevision,
        public readonly CarbonImmutable $retiredAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
