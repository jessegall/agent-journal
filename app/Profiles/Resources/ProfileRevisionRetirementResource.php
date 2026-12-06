<?php

declare(strict_types=1);

namespace App\Profiles\Resources;

use App\Profiles\ProfileKey;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile revision retirement as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProfileRevisionRetirementResource extends Resource
{
    use IncludesRecordMetadata;

    public function __construct(
        public readonly ProfileKey $profileKey,
        public readonly int $profileRevision,
        public readonly CarbonImmutable $retiredAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
