<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Scripts\Data\ScriptTestResultData;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A test run of a script as other code and an agent read it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ScriptTestRunResource extends JournalResource
{
    /**
     * How many cases the script passed.
     */
    #[Computed]
    public int $passed;

    /**
     * @param  string  $id
     * @param  string  $scriptId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $source
     * @param  list<ScriptTestResultData>  $results
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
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
        #[DataCollectionOf(ScriptTestResultData::class)]
        public readonly array $results,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $root = new None(),
    ) {
        $outcomes = array_column($results, 'hasPassed');
        $passed = array_filter($outcomes);

        $this->passed = count($passed);
    }
}
