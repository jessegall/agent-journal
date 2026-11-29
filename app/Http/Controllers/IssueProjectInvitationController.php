<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Connections\InstallLine;
use App\Http\Requests\Connections\IssueProjectInvitationRequest;
use App\Http\Responses\PageActionAnswers;
use App\Projects\Commands\IssueProjectInvitation\IssueProjectInvitationCommand;
use App\Projects\Values\InvitationCode;
use Illuminate\Http\RedirectResponse;

/**
 * Issues an install line through the bus and answers it once. The invitation code is made here, so the command, its receipt
 * and every log hold only its digest. The window's form gets it as a one-time flash beside the page, never in the
 * page's props or history.
 */
final readonly class IssueProjectInvitationController
{
    /**
     * The flash key the window reads the issued line, its expiry, its invitation and its install attempt from.
     */
    public const string ISSUED_LINE = 'issuedLine';

    #[Dispatches(IssueProjectInvitationCommand::class)]
    public function __invoke(
        IssueProjectInvitationRequest $request,
        CommandBus $commands,
        InstallLine $line,
        PageActionAnswers $answers,
    ): RedirectResponse {
        $invitationCode = InvitationCode::generate();
        $issued = $commands->run($request->commandFor($invitationCode));

        $answer = [
            'installLine' => $line->for($invitationCode),
            'expiresAt' => $issued->expiresAt,
            'invitationId' => $issued->invitationId,
            'attemptReference' => $issued->attemptReference,
            'attemptVersion' => $issued->attemptVersion,
        ];

        return $answers->backWith(self::ISSUED_LINE, $answer);
    }
}
