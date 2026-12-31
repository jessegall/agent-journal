<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Http\Enums\StateTone;
use Domain\Projects\Contracts\ProjectPagePart;
use Domain\Projects\Data\ProjectNoticeData;
use Domain\Projects\Data\ProjectPageData;
use Domain\Terminals\Support\OldFolderServices;
use Override;

/**
 * Says on a project's page that its folder service needs to be allowed again, with the command that does it.
 */
final readonly class OldFolderServiceNotice implements ProjectPagePart
{
    private const string COMMAND = 'journal agents allow';

    public function __construct(private OldFolderServices $services) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ProjectPageData $page, string $projectId): ProjectPageData
    {
        if (! $this->services->runsFor($projectId)) {
            return $page;
        }

        return $page->withNotice(ProjectNoticeData::from([
            'tone' => StateTone::Warn,
            'title' => __('terminals.old_folder_service.title'),
            'text' => __('terminals.old_folder_service.text'),
            'command' => self::COMMAND,
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [];
    }
}
