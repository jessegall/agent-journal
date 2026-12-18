<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Scripts\Data\StoreValueData;
use Domain\Scripts\Models\Script;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A value a script keeps between its runs as other code reads it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ScriptStoreValueResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  Option<string>  $scriptId
     * @param  Option<string>  $actorId
     * @param  string  $name
     * @param  StoreValueData  $value
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ScriptResource>  $script
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly Option $scriptId,
        public readonly Option $actorId,
        public readonly string $name,
        public readonly StoreValueData $value,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Script::class)]
        public readonly Option $script,
    ) {}
}
