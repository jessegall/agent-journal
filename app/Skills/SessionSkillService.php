<?php

declare(strict_types=1);

namespace App\Skills;

use App\Files\Contracts\Files;
use App\Files\Data\Depth;
use App\Files\Data\FilePath;
use App\Files\Enums\Permissions;
use App\Files\Enums\Place;
use App\Models\Agents\AgentSession;
use App\Models\Skills\SkillGeneration;
use App\Skills\Contracts\SkillResolver;
use App\Skills\Resolvers\Support\SkillContextReader;

/**
 * Hands a session its skills once, at its first run: the skills its profile and context select from the newest ready
 * generation, written into the session's folder on the session skills volume, which each of its runs mounts read-only
 * where its driver reads skills.
 */
final readonly class SessionSkillService
{
    public function __construct(
        private Files $files,
        private SkillResolver $skills,
        private SkillSelection $selection,
        private SkillContextReader $contexts,
    ) {}

    /**
     * The session's skills folder, made empty when the journal has no ready generation yet.
     */
    public function hand(AgentSession $session): FilePath
    {
        $folder = FilePath::in(Place::SessionSkills, $session->id);
        $this->files->makeFolder($folder, Permissions::Shared);
        $generation = SkillGeneration::findLatestReady();

        if ($generation === null || $session->skill_generation_id !== null) {
            return $folder;
        }

        $session->handSkills($generation, $this->selectedKeys($session, $generation));

        foreach (SessionSkillFiles::of($session, $generation)->files as $path => $bytes) {
            $file = $folder->child($path);
            $this->files->makeFolder($file->parent(), Permissions::Shared);
            $this->files->write($file, $bytes);
        }

        return $folder;
    }

    /**
     * Removes the session's skills folder once the session ended and its container with it.
     */
    public function remove(string $sessionId): void
    {
        $this->files->deleteFolder(FilePath::in(Place::SessionSkills, $sessionId), Depth::levels(2));
    }

    /**
     * The keys the session's profile and context select that the generation holds, in the catalogue's order.
     *
     * @return list<string>
     */
    private function selectedKeys(AgentSession $session, SkillGeneration $generation): array
    {
        $selected = $this->selection->select($this->skills->all(), $this->contexts->forSession($session));

        return array_values(array_filter(
            $selected->selectedKeys(),
            fn (string $key) => $generation->entry($key) !== null,
        ));
    }
}
