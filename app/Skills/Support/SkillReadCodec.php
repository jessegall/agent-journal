<?php

declare(strict_types=1);

namespace App\Skills\Support;

use App\Bus\Contracts\Events\FactCodec;
use App\Skills\Enums\ReadEvidence;
use App\Skills\Events\SkillRead;
use App\States\Contracts\Events\RecordedChange;
use App\States\Data\ChangeOrigin;

/**
 * Writes a skill read for a later delivery and reads it back: the session, the skill, the evidence, when it was read
 * and where the read came from.
 *
 * @implements FactCodec<SkillRead>
 *
 * @deprecated
 */
final readonly class SkillReadCodec implements FactCodec
{
    public function eventClass(): string
    {
        return SkillRead::class;
    }

    public function key(): string
    {
        return 'skills.read';
    }

    public function version(): int
    {
        return 1;
    }

    /**
     * @param  SkillRead  $event
     */
    public function encode(RecordedChange $event): array
    {
        return [
            'session_id' => $event->sessionId,
            'skill_key' => $event->skillKey,
            'evidence' => $event->evidence->value,
            'read_at_microseconds' => $event->readAtMicroseconds,
            'origin' => $event->origin->toFields(),
        ];
    }

    public function decode(array $fields, int $version): SkillRead
    {
        $evidence = ReadEvidence::from($fields['evidence']);
        $origin = ChangeOrigin::fromFields($fields['origin']);

        return new SkillRead($fields['session_id'], $fields['skill_key'], $evidence, $fields['read_at_microseconds'], $origin);
    }
}
