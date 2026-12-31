<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Option;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartCause;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The start of an agent as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class AgentStartResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  StartCause  $cause
     * @param  AgentStartStatus  $status
     * @param  list<StartProgressData>  $steps
     * @param  Option<StartFailureData>  $failure
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $beganAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $inboxId,
        public readonly StartCause $cause,
        public readonly AgentStartStatus $status,
        #[DataCollectionOf(StartProgressData::class)]
        public readonly array $steps,
        public readonly Option $failure,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $beganAt,
    ) {}

    /**
     * Whether the start has come to the prompt of the agent.
     */
    public function isReadingPrompt(): bool
    {
        return array_any($this->steps, static fn (StartProgressData $progress): bool => $progress->isReadingPrompt());
    }

    /**
     * Whether the agent waits for a free place to run.
     */
    public function waitsForPlace(): bool
    {
        return array_any(
            $this->steps,
            static fn (StartProgressData $progress): bool => $progress->isRunningAt(StartStep::WaitForPlace),
        );
    }

    /**
     * Whether it failed without a word of why from its driver.
     */
    public function isSilentFailure(): bool
    {
        return $this->failure
            ->filter(static fn (StartFailureData $failure): bool => $failure->output->isEmpty())
            ->isDefined();
    }
}
