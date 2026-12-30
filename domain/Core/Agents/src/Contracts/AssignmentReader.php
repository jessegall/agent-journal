<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Messages;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the work a child agent was given, for as long as it stands.
 */
#[Scoped]
#[Bind(Messages\AssignmentReader::class)]
interface AssignmentReader
{
    /**
     * The work the child agent does in the inbox; none for anyone else there, and once one of the two agents is gone
     * from it or the brief was deleted.
     *
     * @param  string  $inboxId
     * @param  string  $childActorId
     * @return Option<AgentAssignmentContract>
     */
    public function standingWorkOf(string $inboxId, string $childActorId): Option;

    /**
     * The message that words written at the time answer: this one, or when it was written after them the last one of the
     * parent before that; none without one.
     *
     * @param  string  $inboxId
     * @param  string  $childActorId
     * @param  string  $messageId  the message of the parent the child agent received last
     * @param  CarbonInterface  $writtenAt
     * @return Option<string>
     */
    public function answeredAt(
        string $inboxId,
        string $childActorId,
        string $messageId,
        CarbonInterface $writtenAt,
    ): Option;

    /**
     * The inbox of each child actor whose assignment still stands.
     *
     * @param  list<string>  $childActorIds
     * @return array<string, string>
     */
    public function standingInboxesOf(array $childActorIds): array;
}
