<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Messages\Enums\ReaderAction;
use App\Sessions\Support\StartProfileKey;
use App\Skills\Enums\SkillAccess;
use App\Skills\Support\ProfileSkillChoiceList;

/** Reads the saved settings a domain may add to an agent's start profile. */
interface ProfileSettingsReader
{
    public function keyOf(string $recordId): string|null;

    public function messageWork(StartProfileKey $key, int $revision): ReaderAction;

    /** @return array<string, SkillAccess> */
    public function skillAccesses(StartProfileKey $key): array;

    /** @return list<ProfileSkillChoiceList> */
    public function skillChoices(int $limit): array;
}
