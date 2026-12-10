<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Messages\Enums\ReaderAction;
use App\Sessions\Support\StartProfileKey;
use App\Skills\Enums\SkillAccess;
use App\Skills\Support\SkillAccessesOfProfile;

/** Reads the saved settings a domain may add to an agent's start profile. 
 * @deprecated
 */
interface ProfileSettingsReader
{
    /** The start profile key for the record id, if it is still known. */
    public function keyOf(string $recordId): string|null;

    /** The reader action the profile revision specifies for messages. */
    public function messageWork(StartProfileKey $key, int $revision): ReaderAction;

    /** @return array<string, SkillAccess> */
    public function skillAccesses(StartProfileKey $key): array;

    /** @return list<SkillAccessesOfProfile> */
    public function skillChoices(): array;
}
