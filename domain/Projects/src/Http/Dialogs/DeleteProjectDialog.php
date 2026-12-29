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
use Domain\Projects\Http\Resolvers\ProjectDeletionResolver;
use Domain\Projects\Models\Project;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What would be lost with a project, and the Delete that agrees to lose exactly that.
 */
#[TypeScript]
#[Policy(Project::class, Authorize::Delete)]
#[DialogComponent('components/deletion/ProjectDeletionDialog')]
final class DeleteProjectDialog extends DialogObject
{
    /**
     * Read again when the files were.
     */
    #[DataResolver(ProjectDeletionResolver::class, reloadSignals: [ProjectEvent::class])]
    public LiveProp|ProjectDeletionData $deletion;
}
