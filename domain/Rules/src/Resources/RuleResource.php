<?php

declare(strict_types=1);

namespace Domain\Rules\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Records\Concerns\IncludesNumberFields;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\Models\NumberGroup;
use App\Records\RecordMetadata;
use App\Records\RecordNumber;
use App\Records\Resources\NumberGroupResource;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Models\Rule;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A rule as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class RuleResource extends Resource
{
    use IncludesNumberFields;
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<NumberGroupResource>  $numberGroup
     * @param  RelatedResource<ProjectResource>  $project
     * @param  RelatedResource<RuleResource>  $replacedRule
     */
    public function __construct(
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly string $text,
        public readonly RuleStatus $status,
        public readonly string|null $reason,
        public readonly string|null $proposerType,
        #[Ulid]
        public readonly string|null $proposerId,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(NumberGroup::class)]
        public readonly RelatedResource $numberGroup = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[RelatedResourceOf(Rule::class)]
        public readonly RelatedResource $replacedRule = new RelatedResource(),
    ) {}
}
