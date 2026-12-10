<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Agents\Concerns\IncludesAgentStartConfiguration;
use App\Bus\Support\Validation\ValidationOnRead;
use App\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A child agent an agent dispatches: how it is started and the brief it is sent first, made whole from the
 * dispatch_subagent tool's arguments, which validateAndCreate checks as it reads them.
 *
 * @deprecated
 */
#[ValidationOnRead]
#[MapInputName(SnakeCaseMapper::class)]
final class AgentDispatch extends Dto
{
    use IncludesAgentStartConfiguration;

    public function __construct(
        #[Required, Max(AgentStart::NAME_CHARACTER_LIMIT)]
        public readonly string $name,
        #[Hidden]
        public readonly AgentStartConfiguration $configuration,
        #[Required]
        public readonly string $brief,
        #[Max(100)]
        public readonly StartProfileKey|null $profileKey = null,
    ) {}

    /**
     * The start of the child agent: everything a dispatch shares with an ordinary start.
     */
    public function start(): AgentStart
    {
        return new AgentStart($this->name, $this->configuration, $this->profileKey);
    }
}
