<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Scripts\Models\ScriptRevision;
use Domain\Scripts\Models\ScriptStoreValue;
use Domain\Scripts\Models\ScriptTestRun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A script as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ScriptResource extends JournalResource implements ActionNotice, CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $bindingId
     * @param  string  $name
     * @param  string  $source
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  list<string>  $missing
     * @param  Option<string>  $bindingType
     * @param  Option<ScriptRevisionResource>  $approvedRevision
     * @param  Option<ScriptRevisionResource>  $newestRevision
     * @param  Collection<int, ScriptRevisionResource>  $newestRevisions
     * @param  Collection<int, ScriptTestRunResource>  $newestTestRuns
     * @param  Collection<int, ScriptRevisionResource>  $revisions
     * @param  Collection<int, ScriptStoreValueResource>  $storeValues
     * @param  Collection<int, ScriptTestRunResource>  $testRuns
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $bindingId,
        public readonly string $name,
        public readonly string $source,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly array $missing,
        public readonly Option $bindingType,
        #[RelatedResourceOf(ScriptRevision::class)]
        public readonly Option $approvedRevision,
        #[RelatedResourceOf(ScriptRevision::class)]
        public readonly Option $newestRevision,
        #[RelatedResourceOf(ScriptRevision::class)]
        #[DataCollectionOf(ScriptRevisionResource::class)]
        public readonly Collection $newestRevisions,
        #[RelatedResourceOf(ScriptTestRun::class)]
        #[DataCollectionOf(ScriptTestRunResource::class)]
        public readonly Collection $newestTestRuns,
        #[RelatedResourceOf(ScriptRevision::class)]
        #[DataCollectionOf(ScriptRevisionResource::class)]
        public readonly Collection $revisions,
        #[RelatedResourceOf(ScriptStoreValue::class)]
        #[DataCollectionOf(ScriptStoreValueResource::class)]
        public readonly Collection $storeValues,
        #[RelatedResourceOf(ScriptTestRun::class)]
        #[DataCollectionOf(ScriptTestRunResource::class)]
        public readonly Collection $testRuns,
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
