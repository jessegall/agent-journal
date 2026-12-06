<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Bus\Support\Validation\ValidationOnRead;
use App\Data\Casts\LowercaseCast;
use App\Drivers\DriverKey;
use App\Profiles\ProfileKey;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A child agent an agent dispatches: how it is started and the brief it is sent first, made whole from the
 * dispatch_subagent tool's arguments, which validateAndCreate checks as it reads them.
 */
#[ValidationOnRead]
#[MapInputName(SnakeCaseMapper::class)]
final class AgentDispatch extends Dto
{
    public function __construct(
        #[Required, Max(AgentStart::NAME_CHARACTER_LIMIT)]
        public readonly string $name,
        #[Required, Max(64)]
        public readonly DriverKey $driver,
        #[Required, Ulid, WithCast(LowercaseCast::class)]
        public readonly string $accountId,
        #[Required, Max(128)]
        public readonly string $model,
        #[Required, Max(32)]
        public readonly string $effort,
        #[Required, Max(100)]
        public readonly ProfileKey $profileKey,
        #[Required]
        public readonly string $brief,
    ) {}

    /**
     * The start of the child agent: everything a dispatch shares with an ordinary start.
     */
    public function start(): AgentStart
    {
        return new AgentStart(
            $this->name,
            $this->driver,
            $this->accountId,
            $this->model,
            $this->effort,
            $this->profileKey
        );
    }
}
