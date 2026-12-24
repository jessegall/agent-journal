<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Http;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use Tests\Fixtures\ToolPolicies\Commands\ApproveDraftCommand;
use Tests\Fixtures\ToolPolicies\Models\Note;

#[Policy(Note::class, Authorize::Update)]
final class ApproveDraftController
{
    /**
     * The command that approves the draft.
     */
    public function __invoke(string $draftId): ApproveDraftCommand
    {
        return new ApproveDraftCommand($draftId);
    }
}
