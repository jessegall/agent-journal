<?php

declare(strict_types=1);

namespace App\Problems;

use App\Accounts\Contracts\StartAccounts;
use App\Accounts\Data\EligibleAccountsData;
use App\Agents\Commands\CreateMainAgent\CreateMainAgentCommand;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Bus\Contracts\CommandBus;
use App\Models\Problems\Problem;
use App\Models\Projects\Environment;
use App\Models\Projects\Project;
use App\Problems\Contracts\ProblemConversation;
use App\Problems\Contracts\ProblemHelpChoice;
use App\Problems\Data\ProblemHelpData;
use App\Problems\Data\ProblemRecipientData;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\Values\ProblemHelpRecipient;
use App\Problems\Values\ProblemHelpStart;
use App\Problems\Values\ProblemPage;
use App\Problems\Values\ProblemPicker;
use App\Problems\Values\ProblemRecipient;
use App\Sessions\Contracts\AgentDirectory;
use App\Support\ActorReference;
use App\Support\HomeAgent;
use App\Values\DriverFamily;
use App\Values\ProfileBase;

/**
 * Who helps with a problem and what they are told: an agent the owner may see, or a new main agent in the local
 * project on the start choices given, and a plain first message made only of the problem's safe words.
 */
final readonly class ProblemHelp
{
    public function __construct(
        private AgentDirectory $agents,
        private CommandBus $commands,
        private ProblemAccess $access,
        private ProblemConversation $conversation,
        private StartAccounts $starts,
        private DriverCatalogue $drivers,
    ) {}

    /**
     * One page of the agents the owner may hand a problem to, matched by name then id, each with its state and the
     * session it runs; the new agent's start choices only when asked. Without the conversation domain, or for anyone but the owner, the
     * picker is refused before any read.
     *
     * @throws ProblemRefused
     */
    public function page(ActorReference $owner, ProblemPicker $picker): ProblemHelpData
    {
        if (! $this->access->isOwner()) {
            throw ProblemRefused::unavailable();
        }

        $this->conversation->assertAvailable();

        $matching = array_values(array_filter(
            $this->agents->visible(),
            fn (HomeAgent $agent) => ! $agent->isRetired && $this->matches($agent, $picker->query),
        ));

        $shown = array_slice($matching, $picker->page->offset, ProblemPage::SIZE);

        return ProblemHelpData::from([
            'readKey' => $picker->readKey,
            'recipients' => array_map(fn (HomeAgent $agent) => ProblemRecipientData::from([
                'id' => $agent->agentId,
                'label' => $agent->name,
                'state' => $agent->presence->label(),
                'expectedSessionId' => $agent->sessionId,
            ]), $shown),
            'startAccounts' => $picker->isChoosingStart ? $this->startAccounts() : [],
            'next' => count($matching) > $picker->page->offset + ProblemPage::SIZE ? $picker->page->next($owner) : null,
            'previous' => $picker->page->previous($owner),
        ]);
    }

    /**
     * The checked recipient: an agent no longer visible or retired in another tab is refused; a new agent is made
     * here, in the handoff's own transaction, so a refusal later leaves none.
     *
     * @throws ProblemRefused
     */
    public function recipient(ProblemHelpChoice $choice): ProblemRecipient
    {
        return $choice->recipientIn($this);
    }

    /**
     * An existing agent the owner picked, refused when it was retired since the picker showed it.
     *
     * @throws ProblemRefused
     */
    public function existingRecipient(ProblemHelpRecipient $choice): ProblemRecipient
    {
        $agent = $this->agents->visibleAgent($choice->actorId);

        if ($agent->isRetired) {
            throw ProblemRefused::recipientUnavailable();
        }

        return new ProblemRecipient(ActorReference::forAgent($agent->agentId), $choice->expectedSessionId);
    }

    /**
     * A new main agent of the local project, started for the problem with the driver, model and account chosen.
     */
    public function newRecipient(ProblemHelpStart $choice): ProblemRecipient
    {
        $actor = $this->commands->run(new CreateMainAgentCommand(
            Environment::findDefaultOf(Project::findLocal()->id)->installationWorkspace(),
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

    /**
     * Whether the agent's name, or else its id, holds the search; an empty search matches every agent.
     */
    private function matches(HomeAgent $agent, string $query): bool
    {
        return $query === ''
            || mb_stripos($agent->name, $query) !== false
            || str_starts_with($agent->agentId, strtolower($query));
    }

    /**
     * For each driver family, the accounts a new main agent may start on, as the start picker reads them.
     *
     * @return list<EligibleAccountsData>
     */
    private function startAccounts(): array
    {
        return array_map(
            fn (DriverFamily $family) => $this->starts->forProfileStart($family->key, ProfileBase::mainAgent()->key),
            $this->drivers->families(),
        );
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
