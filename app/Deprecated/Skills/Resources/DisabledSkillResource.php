<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesActorFields;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A disabled skill as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class DisabledSkillResource extends Resource
{
    use IncludesActorFields;
    use IncludesRecordMetadata;

    public function __construct(
        public readonly string $skillKey,
        #[Hidden]
        public readonly ActorReference $actor,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
