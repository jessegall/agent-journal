<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use App\Bus\Support\Validation\ValidationOnRead;
use App\Data\Casts\LowercaseCast;
use Domain\Problems\Commands\RequestProblemHelp\RequestProblemHelpCommand;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Dto;

/**
 * A handoff as the owner asks for it: the problem and version they saw, an existing agent with the session it showed,
 * and an optional note.
 *
 * @deprecated
 */
#[ValidationOnRead]
final class ProblemHandoff extends Dto
{
    /**
     * The most characters a handoff's note holds.
     */
    public const int NOTE_CHARACTER_LIMIT = 4000;

    public function __construct(
        #[Required, Ulid, WithCast(LowercaseCast::class)]
        public readonly string $id,
        #[Required, Min(1)]
        public readonly int $version,
        #[Required, Ulid, WithCast(LowercaseCast::class)]
        public readonly string $actorId,
        #[Ulid, WithCast(LowercaseCast::class)]
        public readonly string|null $expectedSessionId = null,
        #[Nullable, Max(self::NOTE_CHARACTER_LIMIT)]
        public readonly string $note = '',
    ) {}

    public function command(): RequestProblemHelpCommand
    {
        $problem = new ProblemVersion($this->id, $this->version);
        $recipient = new ProblemHelpRecipient($this->actorId, $this->expectedSessionId);

        return new RequestProblemHelpCommand($problem, $recipient, $this->note);
    }
}
