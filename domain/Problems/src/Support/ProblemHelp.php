<?php

declare(strict_types=1);

namespace Domain\Problems\Support;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Inboxes\Contracts\ProblemHandoff;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Contracts\AgentCatalogue;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Problems\Data\ProblemHelpData;
use Domain\Problems\Data\ProblemRecipientData;
use Domain\Problems\Dtos\ProblemHelpRecipient;
use Domain\Problems\Dtos\ProblemPage;
use Domain\Problems\Dtos\ProblemPicker;
use Domain\Problems\Dtos\ProblemRecipient;
use Domain\Problems\Exceptions\ProblemRefused;
use Domain\Problems\Models\Problem;

/**
 * Who helps with a problem and what they are told: an agent the owner may see, or a new agent in the local
 * project on the start choices given, and a plain first message made only of the problem's safe words.
 */
final readonly class ProblemHelp
{
    /**
     * The most agents the picker reads; more agents than this is not a working setup.
     */
    private const int AGENTS_READ_LIMIT = 50;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private AgentCatalogue $agents,
        private ProblemAccess $access,
        private ProblemHandoff $handoff,

    ) {}

    /**
     * One page of the agents the owner may hand a problem to, matched by name then id, each with its state and the
     * session it runs; the new agent's start choices only when asked. Without a handoff destination, or for anyone but the owner, the
     * picker is refused before any read.
     *
     * @throws ProblemRefused
     */
    public function page(ActorReference $owner, ProblemPicker $picker): ProblemHelpData
    {
        if (! $this->access->isOwner()) {
            throw ProblemRefused::unavailable();
        }

        $this->handoff->assertAvailable();

        $matching = $this->matchingAgents($picker);
        $shown = array_slice($matching, $picker->page->offset, ProblemPage::SIZE);
        $recipients = $this->recipientsOf($shown);

        return ProblemHelpData::from([
            'recipients' => $recipients,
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

        if ($agent->isRetired()) {
            throw ProblemRefused::recipientUnavailable();
        }

        return new ProblemRecipient(ActorReference::forAgent($agent->id), $choice->expectedSessionId);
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
     * Whether the picker offers the agent: it still works and its name or id holds the search.
     */
    private function isOffered(Agent $agent, string $query): bool
    {
        return ! $agent->isRetired() && $this->matches($agent, $query);
    }

    /**
     * Whether the agent's name, or else its id, holds the search; an empty search matches every agent.
     */
    private function matches(Agent $agent, string $query): bool
    {
        return $query === ''
            || mb_stripos($agent->name, $query) !== false
            || str_starts_with($agent->id, strtolower($query));
    }

    /**
     * Each agent as the picker offers it, with the session it runs now, read in one query.
     *
     * @param  list<Agent>  $agents
     * @return list<ProblemRecipientData>
     */
    private function recipientsOf(array $agents): array
    {
        $ids = array_map(fn (Agent $agent) => $agent->id, $agents);
        $sessions = $this->session->runningForAgents($ids)->many()->resolve()->keyBy('agent_id');

        $recipients = [];

        foreach ($agents as $agent) {
            $recipients[] = ProblemRecipientData::ofAgent($agent, $sessions->get($agent->id));
        }

        return $recipients;
    }

    /**
     * @param  list<Agent>  $matching
     */
    private function next(array $matching, ProblemPicker $picker, ActorReference $owner): string|null
    {
        if (! $this->hasAnotherPage($matching, $picker)) {
            return null;
        }

        return $picker->page->next($owner);
    }

    private function noteLine(string $note): string
    {
        if (! $this->hasNoteText($note)) {
            return '';
        }

        return "\n\nA note from the owner:\n".trim($note);
    }

    /** @return list<Agent> */
    private function matchingAgents(ProblemPicker $picker): array
    {
        $agents = $this->agents->visibleQuery()->byCreatedAt()->limit(self::AGENTS_READ_LIMIT)->get()->all();
        $visible = array_filter($agents, fn (Agent $agent) => $this->isOffered($agent, $picker->query));

        return array_values($visible);
    }

    /** @param  array<array-key, mixed>  $matching */
    private function hasAnotherPage(array $matching, ProblemPicker $picker): bool
    {
        return count($matching) <= $picker->page->offset + ProblemPage::SIZE === false;
    }

    private function hasNoteText(string $note): bool
    {
        return trim($note) !== '';
    }
}
