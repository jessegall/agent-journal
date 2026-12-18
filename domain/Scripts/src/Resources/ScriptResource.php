<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A script as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ScriptResource extends JournalResource implements ActionNotice, CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $name
     * @param  string  $source
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  list<string>  $missing
     * @param  Option<string>  $bindingType
     * @param  Option<string>  $bindingId
     * @param  Option<ScriptRevisionResource>  $newestRevision
     * @param  Collection<int, ScriptRevisionResource>  $newestRevisions
     * @param  Collection<int, ScriptTestRunResource>  $newestTestRuns
     * @param  Collection<int, ScriptRevisionResource>  $revisions
     * @param  Collection<int, ScriptStoreValueResource>  $storeValues
     * @param  Collection<int, ScriptTestRunResource>  $testRuns
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $name,
        public readonly string $source,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly array $missing,
        public readonly Option $bindingType = new None(),
        public readonly Option $bindingId = new None(),
        public readonly Option $newestRevision = new None(),
        #[DataCollectionOf(ScriptRevisionResource::class)]
        public readonly Collection $newestRevisions = new Collection(),
        #[DataCollectionOf(ScriptTestRunResource::class)]
        public readonly Collection $newestTestRuns = new Collection(),
        #[DataCollectionOf(ScriptRevisionResource::class)]
        public readonly Collection $revisions = new Collection(),
        #[DataCollectionOf(ScriptStoreValueResource::class)]
        public readonly Collection $storeValues = new Collection(),
        #[DataCollectionOf(ScriptTestRunResource::class)]
        public readonly Collection $testRuns = new Collection(),
    ) {}

    /**
     * The notice that says the script is saved.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('scripts.resource.action_notice', ['name' => $this->name]);
    }

    /**
     * What the user reads once the script is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('scripts.resource.created_notice');
    }
}
