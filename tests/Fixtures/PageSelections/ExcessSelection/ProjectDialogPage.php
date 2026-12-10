<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageSelections\ExcessSelection;

use App\Http\Pages\PageObject;
use Inertia\OptionalProp;

/**
 * A project dialog with three branches that open one at a time, and the two agent lists an assignment move changes.
 */
final class ProjectDialogPage extends PageObject
{
    public OptionalProp|string $exportItems;

    public OptionalProp|string $githubAccount;

    public OptionalProp|string $latestImport;

    public OptionalProp|string $assignedAgents;

    public OptionalProp|string $otherAgents;

    /**
     * The page under the fixture's pages.
     */
    public function component(): string
    {
        return 'projects/Dialog';
    }
}
