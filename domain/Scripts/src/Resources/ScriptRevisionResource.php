<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Scripts\Data\CompiledScriptData;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A saved revision of a script as other code reads it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ScriptRevisionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $scriptId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $source
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<CompiledScriptData>  $compiled
     * @param  Option<ScriptResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $scriptId,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $source,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $compiled = new None(),
        public readonly Option $root = new None(),
    ) {}
}
