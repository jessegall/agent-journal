<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Projects\Contracts\SetupOptionReader;
use Domain\Projects\Data\AddProjectDialogData;
use Override;

/**
 * Builds the add project dialog with every way a domain offers to connect a project.
 *
 * @implements PageResolver<AddProjectDialogData>
 */
final readonly class AddProjectDialogDataResolver implements PageResolver
{
    public function __construct(private SetupOptionReader $ways) {}

    /**
     * The add project dialog with a card for each way to connect a project.
     */
    #[Override]
    public function resolve(): AddProjectDialogData
    {
        return AddProjectDialogData::ofOptions($this->ways->dialogOptions());
    }
}
