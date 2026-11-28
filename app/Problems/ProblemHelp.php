<?php

declare(strict_types=1);

namespace App\Problems;

use App\Agents\Commands\CreateMainAgent\CreateMainAgentCommand;
use App\Bus\Contracts\CommandBus;
use App\Models\Problems\Problem;
use App\Models\Projects\Project;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\Values\ProblemHelpRecipient;
use App\Problems\Values\ProblemHelpStart;
use App\Problems\Values\ProblemRecipient;
use App\Sessions\Contracts\AgentDirectory;
use App\Support\ActorReference;

/**
 * Who helps with a problem and what they are told: an agent the owner may see, or a new main agent in the local
 * project on the start choices given, and a plain first message made only of the problem's safe words.
 */
final readonly class ProblemHelp
{
    public function __construct(private AgentDirectory $agents, private CommandBus $commands) {}

    /**
     * The checked recipient: an agent no longer visible or retired in another tab is refused; a new agent is made
     * here, in the handoff's own transaction, so a refusal later leaves none.
     *
     * @throws ProblemRefused
     */
    public function recipient(ProblemHelpRecipient|ProblemHelpStart $choice): ProblemRecipient
    {
        if ($choice instanceof ProblemHelpRecipient) {
            $agent = $this->agents->visibleAgent($choice->actorId);

            if ($agent->isRetired) {
                throw ProblemRefused::recipientUnavailable();
            }

            return new ProblemRecipient(ActorReference::forAgent($agent->agentId), $choice->expectedSessionId);
        }

        $actor = $this->commands->run(new CreateMainAgentCommand(
            Project::findLocal()->id,
            $choice->driver,
            $choice->model,
            $choice->account,
        ));

        return new ProblemRecipient($actor, null);
    }

    /**
     * The first message: the problem, where it comes from and since when, why, what to do, what the journal tried,
     * and the owner's note as plain text; never a secret, a raw diagnostic or an address.
     */
    public function text(Problem $problem, string $note): string
    {
        $observation = $problem->observation;
        $since = $problem->since->utc()->format('Y-m-d H:i').' UTC';
        $command = $observation->command === null ? '' : "\nCommand: {$observation->command}";
        $attempt = $this->attemptOf($problem);
        $noteLine = trim($note) === '' ? '' : "\n\nA note from the owner:\n".trim($note);

        return <<<TEXT
            The journal has a problem I would like your help with: {$observation->title}.

            Source: {$observation->source}
            Since: {$since}
            Why: {$observation->reason}
            What to do: {$observation->advice}{$command}{$attempt}{$noteLine}
            TEXT;
    }

    private function attemptOf(Problem $problem): string
    {
        if ($problem->repair_release === null) {
            return '';
        }

        $outcome = $problem->repair_failure === null ? 'it is under way' : "it failed: {$problem->repair_failure}";

        return "\nWhat the journal tried: an upgrade to release {$problem->repair_release}; {$outcome}";
    }
}
