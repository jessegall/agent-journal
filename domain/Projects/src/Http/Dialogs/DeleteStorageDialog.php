<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\DialogObject;
use Domain\Projects\Data\ProjectDeletionData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Http\Resolvers\StorageDeletionResolver;
use Domain\Projects\Models\ProjectStorage;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What would be lost with one copy of a project's files, and the Delete that agrees to lose exactly that.
 */
#[TypeScript]
#[Policy(ProjectStorage::class, Authorize::Delete)]
#[DialogComponent('components/deletion/ProjectDeletionDialog')]
final class DeleteStorageDialog extends DialogObject
{
    /**
     * Read again when the files were.
     */
    #[DataResolver(StorageDeletionResolver::class, reloadSignals: [ProjectEvent::class])]
    public LiveProp|ProjectDeletionData $deletion;
}
