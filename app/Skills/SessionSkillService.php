<?php

declare(strict_types=1);

namespace App\Skills;

use App\Agents\Models\AgentSession;
use App\Drivers\DriverService;
use App\Resolvers\Skills\Scopes\ReadyGenerationScope;
use App\Resolvers\Skills\SkillGenerationResolver;
use App\Resolvers\Skills\SkillRecipientResolver;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Dtos\SkillEntry;
use App\Skills\Models\SkillGeneration;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\Depth;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Hands a session its skills at every start of a run: the skills its profile and context select from the newest ready
 * generation, written again into the session's folder on the session skills volume, which each of its runs mounts
 * read-only where its driver reads skills.
 */
final readonly class SessionSkillService
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SkillGenerationResolver $generation,

        // ----------[ Dependencies ]----------

        private FileService $files,
        private SkillRepository $skills,
        private SelectedSkillList $selection,
        private DriverService $drivers,

    ) {}

    /**
     * The session's skills folder, written again from the newest skills; it is empty when the journal has no ready
     * generation yet. Only a change of generation or of skills hands them anew, so an unchanged run asks nothing again.
     */
    public function hand(AgentSession $session): FilePath
    {
        $folder = FilePath::in(RootFolder::SessionSkills, $session->id);
        $this->files->makeFolder($folder, Permission::Shared);
        $ready = $this->generation->withScope(new ReadyGenerationScope())->optional()->resolve();

        if ($ready->isEmpty()) {
            return $folder;
        }

        $selected = $this->selectFor($session, $ready->get());

        $this->writeSelection($folder, $selected);

        return $folder;
    }

    public function handToTerminal(AgentSession $session): SessionSkillFileWriter
    {
        $ready = $this->generation->withScope(new ReadyGenerationScope())->optional()->resolve();

        if ($ready->isEmpty()) {
            return SessionSkillFileWriter::none();
        }

        return $this->selectFor($session, $ready->get());
    }

    private function selectFor(AgentSession $session, SkillGeneration $generation): SessionSkillFileWriter
    {
        $keys = $this->selectedKeys($session, $generation);

        if ($this->hasSelectionChanged($session, $generation, $keys)) {
            $session->handSkills($generation, $keys, $this->mandatoryAmong($keys, $session));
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

    /**
     * The keys the session's profile and context select that the generation holds, in the catalogue's order.
     *
     * @return list<string>
     */
    private function selectedKeys(AgentSession $session, SkillGeneration $generation): array
    {
        $recipient = SkillRecipientResolver::forSession($session)->resolve();
        $selected = $this->selection->select($this->skills->all(), $recipient);

        $selectedKeys = array_filter(
            $selected->selectedKeys(),
            fn (string $key) => $generation->entry($key) !== null,
        );

        return array_values($selectedKeys);
    }

    /**
     * The keys among these whose skills the session's agent must read before its work; none when its driver cannot
     * report a read, as such an agent could never finish reading.
     *
     * @param  list<string>  $keys
     * @return list<string>
     */
    private function mandatoryAmong(array $keys, AgentSession $session): array
    {
        if (! $this->drivers->get($session->driver_key)->reportsSkillReads()) {
            return [];
        }

        $mandatory = array_filter($this->skills->all(), fn (SkillEntry $skill) => $skill->isMandatory);
        $mandatoryKeys = array_map(fn (SkillEntry $skill) => $skill->key->key, $mandatory);

        return array_values(array_intersect($keys, $mandatoryKeys));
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

    /** @param  array<array-key, mixed>  $keys */
    private function hasSelectionChanged(
        \App\Agents\Models\AgentSession $session,
        \App\Skills\Models\SkillGeneration $generation,
        array $keys,
    ): bool
    {
        return $session->skill_generation_id !== $generation->id || $session->skill_keys !== $keys;
    }
}
