<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Records\Models\NumberGroup;
use App\Records\Resources\NumberGroupResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry of the library: its type, a document or a report, and the record's id.
 *
 * @deprecated
 */
#[TypeScript]
final class LibraryEntryResource extends Resource
{
    /**
     * @param  RelatedResource<NumberGroupResource>  $numberGroup
     * @param  RelatedResource<ProjectResource>  $project
     */
    public function __construct(
        public readonly string $type,
        #[Ulid]
        public readonly string $id,
        #[RelatedResourceOf(NumberGroup::class)]
        public readonly RelatedResource $numberGroup = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
    ) {}
}
