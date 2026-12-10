<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesActorFields;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Projects\Enums\ProjectExportAttemptStatus;
use App\Deprecated\Projects\Models\HostMachineFolder;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A project export attempt as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectExportAttemptResource extends Resource
{
    use IncludesActorFields;

    /**
     * @param  RelatedResource<HostMachineFolderResource>  $linkedFolder
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly ProjectExportAttemptStatus $status,
        public readonly string|null $folderName,
        public readonly string|null $reportedPath,
        public readonly string|null $hostMachineName,
        public readonly CarbonImmutable $expiresAt,
        public readonly CarbonImmutable $createdAt,
        public readonly CarbonImmutable $updatedAt,
        #[RelatedResourceOf(HostMachineFolder::class)]
        public readonly RelatedResource $linkedFolder = new RelatedResource(),
    ) {}
}
