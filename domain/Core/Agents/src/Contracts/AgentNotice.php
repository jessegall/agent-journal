<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Options\Option;

/**
 * Work that waits for an agent, such as a new message in its inbox or a command it waited on that ended.
 */
interface AgentNotice
{
    /**
     * The id of the agent's actor.
     */
    public function actorId(): string;

    /**
     * What the notice is about, the same for the same work however often it is handed over.
     */
    public function source(): string;

    /**
     * What the agent is sent.
     */
    public function text(): string;

    /**
     * Who wrote the news; empty for the journal's own.
     *
     * @return list<string>
     */
    public function writerIds(): array;

    /**
     * The inbox of the message the notice hands over, so the agent reads it once sent; none for other work.
     *
     * @return Option<string>
     */
    public function messageInboxId(): Option;

    /**
     * The version of that message the text holds; none for other work.
     *
     * @return Option<int>
     */
    public function messageVersion(): Option;
}
