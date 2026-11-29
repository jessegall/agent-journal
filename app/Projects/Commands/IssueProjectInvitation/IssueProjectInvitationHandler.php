<?php

declare(strict_types=1);

namespace App\Projects\Commands\IssueProjectInvitation;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Enums\ConnectionAuditType;
use App\Connections\InstallLineAvailability;
use App\Models\Projects\ConnectionAudit;
use App\Models\Projects\Environment;
use App\Models\Projects\InstallAttempt;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectInvitation;
use App\Projects\Exceptions\InstallLinesUnavailable;
use App\Projects\Values\IssuedInvitation;

/**
 * Refuses unless this server may issue install lines, then, holding the install attempt's row: moves the attempt to
 * its next version, revokes its line still pending and records the new one, in one transaction. A spent or cancelled
 * attempt answers what came of it and issues nothing.
 */
final readonly class IssueProjectInvitationHandler implements CommandHandler
{
    public function __construct(private InstallLineAvailability $availability) {}

    public function handle(IssueProjectInvitationCommand $command): IssuedInvitation
    {
        if (! $this->availability->canIssue()) {
            throw InstallLinesUnavailable::now();
        }

        $owner = $command->dispatchedBy()->actorId();
        $attempt = $this->attemptOf($command, $owner);
        $isFirstLine = $attempt->version === 0;
        $attempt->replace($command->seenVersion);

        foreach (ProjectInvitation::findLockedPendingOf($attempt) as $pending) {
            $pending->revoke();
        }

        $invitation = ProjectInvitation::create($attempt, $command->invitationCodeDigest);
        $type = $isFirstLine ? ConnectionAuditType::Issued : ConnectionAuditType::Replaced;
        ConnectionAudit::createForInvitation($type, $owner, $invitation);

        return new IssuedInvitation(
            $invitation->id,
            $invitation->expires_at->toIso8601String(),
            $attempt->reference,
            $attempt->version,
        );
    }

    /**
     * The attempt the line is for, locked: the one its reference names, or the owner's attempt under the issuance
     * key, opened now for its target when there is none: a new project, or an environment of the project it joins.
     */
    private function attemptOf(IssueProjectInvitationCommand $command, string $owner): InstallAttempt
    {
        if ($command->attemptReference !== null) {
            return InstallAttempt::findLockedOfOwner($owner, $command->attemptReference);
        }

        if ($command->projectId === null) {
            return InstallAttempt::create($owner, $command->issuanceKey, null);
        }

        $project = Project::findForId($command->projectId);
        $joins = Environment::findForProjectById($project->id, (string) $command->environmentId);

        return InstallAttempt::create($owner, $command->issuanceKey, $joins);
    }
}
