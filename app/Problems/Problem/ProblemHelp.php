<?php

declare(strict_types=1);

namespace App\Problems\Problem;

use App\Actors\ActorReference;
use App\Problems\Contracts\ProblemConversation;
use App\Problems\Data\ProblemHelpData;
use App\Problems\Data\ProblemRecipientData;
use App\Problems\Dtos\ProblemHelpRecipient;
use App\Problems\Dtos\ProblemPage;
use App\Problems\Dtos\ProblemPicker;
use App\Problems\Dtos\ProblemRecipient;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\Models\Problem;
use App\Sessions\Contracts\AgentDirectory;
use App\Support\HomeAgent;

/**
 * Who helps with a problem and what they are told: an agent the owner may see, or a new agent in the local
 * project on the start choices given, and a plain first message made only of the problem's safe words.
 */
final readonly class ProblemHelp
{
    public function __construct(
        private AgentDirectory $agents,
        private ProblemAccess $access,
        private ProblemConversation $conversation,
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

        $visible = array_filter(
            $this->agents->visible(),
            fn (HomeAgent $agent) => ! $agent->isRetired && $this->matches($agent, $picker->query),
        );

        $matching = array_values($visible);

        $shown = array_slice($matching, $picker->page->offset, ProblemPage::SIZE);

        return ProblemHelpData::from([
            'readKey' => $picker->readKey,
            'recipients' => array_map(fn (HomeAgent $agent) => ProblemRecipientData::from([
                'id' => $agent->agentId,
                'label' => $agent->name,
                'state' => $agent->presence->label(),
                'expectedSessionId' => $agent->sessionId,
            ]), $shown),
            'next' => $this->next($matching, $picker, $owner),
            'previous' => $picker->page->previous($owner),
        ]);
    }

    /**
     * The checked recipient: the agent the owner picked, refused when it is no longer visible or was retired since the
     * picker showed it.
     *
     * @throws ProblemRefused
     */
    public function recipient(ProblemHelpRecipient $choice): ProblemRecipient
    {
        $agent = $this->agents->visibleAgent($choice->actorId);

        if ($agent->isRetired) {
            throw ProblemRefused::recipientUnavailable();
        }

        return new ProblemRecipient(ActorReference::forAgent($agent->agentId), $choice->expectedSessionId);
    }

    /**
     * The first message: the problem, where it comes from and since when, why, what to do, and the owner's note as
     * plain text; never a secret, a raw diagnostic or an address.
     */
    public function text(Problem $problem, string $note): string
    {
        $observation = $problem->observation;
        $since = $problem->since->utc()->format('Y-m-d H:i').' UTC';
        $command = $observation->command === null ? '' : "\nCommand: {$observation->command}";
        $noteLine = $this->noteLine($note);

        return <<<TEXT
            The journal has a problem I would like your help with: {$observation->title}.

            Source: {$observation->source}
            Since: {$since}
            Why: {$observation->reason}
            What to do: {$observation->advice}{$command}{$noteLine}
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
     * @param  list<HomeAgent>  $matching
     */
    private function next(array $matching, ProblemPicker $picker, ActorReference $owner): string|null
    {
        if (count($matching) <= $picker->page->offset + ProblemPage::SIZE) {
            return null;
        }

        return $picker->page->next($owner);
    }

    private function noteLine(string $note): string
    {
        if (trim($note) === '') {
            return '';
        }

        return "\n\nA note from the owner:\n".trim($note);
    }
}
