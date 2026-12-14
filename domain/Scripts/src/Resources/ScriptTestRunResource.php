<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Engine\Data\JournalResource;
use Domain\Scripts\Data\ScriptTestResultData;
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
     * @param  int  $number
     * @param  list<ScriptTestResultData>  $results
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $scriptId,
        public readonly int $number,
        #[DataCollectionOf(ScriptTestResultData::class)]
        public readonly array $results,
    ) {
        $outcomes = array_column($results, 'hasPassed');
        $passed = array_filter($outcomes);

        $this->passed = count($passed);
    }
}
