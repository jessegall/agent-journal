<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Dtos;

use App\Agents\Models\AgentSession;
use Illuminate\Support\Str;
use PhpOption\Option;
use Spatie\LaravelData\Dto;

/**
 * What a kept driver's protocol works with: the session, the generation that runs it, the id of the provider's session
 * and whether an earlier generation already ran it, and the model and effort it was started on.
 *
 * @deprecated
 */
final class DriverContext extends Dto
{
    public function __construct(
        public readonly string $sessionId,
        public readonly string $generation,
        public readonly string $resumeId,
        public readonly bool $isResumed,
        public readonly string $model,
        public readonly string $effort,
    ) {}

    /**
     * The context of a new generation of the session's driver, loaded with it: the provider's session an earlier
     * generation ran is resumed, and the first generation starts one under a new id.
     */
    public static function ofGeneration(AgentSession $session, string $generation): self
    {
        $resumed = Option::fromValue($session->driver?->resume_id);
        $resumeId = $resumed->getOrCall(static fn () => (string) Str::uuid());

        return new self($session->id, $generation, $resumeId, $resumed->isDefined(), $session->model, $session->effort);
    }

    /**
     * The same context once the provider named its session, which a later generation resumes.
     */
    public function resumingAs(string $resumeId): self
    {
        return clone ($this, ['resumeId' => $resumeId]);
    }
}
