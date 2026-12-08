<?php

declare(strict_types=1);

namespace App\Skills;

use App\Agents\Models\AgentSession;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\Depth;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;

/**
 * Writes a session's skills folder on the session skills volume, which each of its runs mounts read-only where its
 * driver reads skills, from the skills the session was handed; and removes it once the session ended.
 */
final readonly class SessionSkillService
{
    public function __construct(private FileService $files) {}

    /**
     * The session's skills folder, written again from the skills it holds; it stays empty while it holds none.
     */
    public function writeFolder(AgentSession $session): FilePath
    {
        $folder = FilePath::in(RootFolder::SessionSkills, $session->id);
        $this->files->makeFolder($folder, Permission::Shared);
        $generation = $session->skillGeneration;

        if ($generation === null) {
            return $folder;
        }

        $this->writeSelection($folder, SessionSkillFileWriter::of($session, $generation));

        return $folder;
    }

    /**
     * The skill files the session holds, for a terminal that writes them itself.
     */
    public function filesFor(AgentSession $session): SessionSkillFileWriter
    {
        $generation = $session->skillGeneration;

        if ($generation === null) {
            return SessionSkillFileWriter::none();
        }

        return SessionSkillFileWriter::of($session, $generation);
    }

    /**
     * Removes the session's skills folder once the session ended and its container with it.
     */
    public function remove(string $sessionId): void
    {
        $this->files->deleteFolder(FilePath::in(RootFolder::SessionSkills, $sessionId), Depth::levels(2));
    }

    private function writeSelection(FilePath $folder, SessionSkillFileWriter $selected): void
    {
        $this->files->deleteFolder($folder, Depth::levels(2));
        $this->files->makeFolder($folder, Permission::Shared);

        foreach ($selected->files as $path => $bytes) {
            $file = $folder->child($path);
            $this->files->makeFolder($file->parent(), Permission::Shared);
            $this->files->write($file, $bytes);
        }
    }
}
