<?php

declare(strict_types=1);

namespace App\Deprecated\Skills;

use App\Agents\Resources\AgentSessionResource;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\Depth;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Skills\SessionSkillFileWriter;

/**
 * Writes a session's skills folder on the session skills volume, which each of its runs mounts read-only where its
 * driver reads skills, from the skills the session was handed; and removes it once the session ended.
 *
 * @deprecated
 */
final readonly class SessionSkillService
{
    public function __construct(private FileService $files) {}

    /**
     * The session's skills folder, written again from the skills it holds; it stays empty while it holds none.
     */
    public function writeFolder(AgentSessionResource $session): FilePath
    {
        $folder = FilePath::in(RootFolder::SessionSkills, $session->id);
        $this->files->makeFolder($folder, Permission::Shared);

        if ($session->skillGeneration->doesNotExist()) {
            return $folder;
        }

        $generation = $session->skillGeneration->resolve();
        $writer = SessionSkillFileWriter::of($session, $generation);
        $this->writeSelection($folder, $writer);

        return $folder;
    }

    /**
     * The skill files the session holds, for a terminal that writes them itself.
     */
    public function filesFor(AgentSessionResource $session): SessionSkillFileWriter
    {
        if ($session->skillGeneration->doesNotExist()) {
            return SessionSkillFileWriter::none();
        }

        $generation = $session->skillGeneration->resolve();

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
