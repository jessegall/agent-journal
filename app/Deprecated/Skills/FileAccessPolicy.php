<?php

declare(strict_types=1);

namespace App\Deprecated\Skills;

use App\Deprecated\Access\Contracts\FileAccessPolicy as FileAccessPolicyContract;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Support\Files\Enums\FileAccess;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Keeps the skills the journal delivers its own: an agent never writes a SKILL.md.
 *
 * @deprecated
 */
final readonly class FileAccessPolicy implements FileAccessPolicyContract
{
    private const string SKILL_FILE = 'SKILL.md';

    public function refusalFor(string $sessionId, FileAccess $access, string $path): Option
    {
        if ($this->isModifyingSkillFile($access, $path)) {
            return Some::create(AgentText::of('core.drivers.delivered_skill'));
        }

        return None::create();
    }

    private function isModifyingSkillFile(FileAccess $access, string $path): bool
    {
        return $access === FileAccess::Write && basename($path) === self::SKILL_FILE;
    }
}
