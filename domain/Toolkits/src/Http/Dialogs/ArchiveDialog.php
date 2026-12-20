<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Dialogs;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\DialogObject;
use Domain\Toolkits\Data\ToolkitArchiveFormData;
use Domain\Toolkits\Events\ToolkitArchiveEvent;
use Domain\Toolkits\Http\Resolvers\ToolkitArchiveFormResolver;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Makes tools of a release archive.
 */
#[TypeScript]
#[DialogComponent('components/dialog/ToolkitArchiveDialog')]
final class ArchiveDialog extends DialogObject
{
    /**
     * The archive the viewer is making tools of, read again while its check runs.
     */
    #[DataResolver(ToolkitArchiveFormResolver::class, reloadSignals: [ToolkitArchiveEvent::class])]
    public LiveProp|ToolkitArchiveFormData $archive;
}
