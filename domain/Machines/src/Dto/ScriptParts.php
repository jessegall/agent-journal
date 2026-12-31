<?php

declare(strict_types=1);

namespace Domain\Machines\Dto;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalDto;
use Domain\Machines\Enums\ProgramSystem;

/**
 * What the script of one line holds: its number, where it leads, the program it may run, both keys of the journal and
 * the user it is for.
 */
final class ScriptParts extends JournalDto
{
    public function __construct(
        public readonly string $number,
        public readonly MachineSite $site,
        public readonly SealedProgram $program,
        public readonly string $journalKeyDigest,
        public readonly string $orderKey,
        public readonly string $ownerId,
        public readonly string $ownerName,
    ) {}

    /**
     * What stands in place of each mark of the shell script that installs the program.
     *
     * @return array<string, int|string>
     */
    #[KeyedByName('each mark of the script')]
    public function placeholders(): array
    {
        $program = $this->program;

        return [
            '@NUMBER@' => $this->number,
            '@VERSION@' => $program->version,
            '@ADDRESSES@' => implode(' ', array_map(escapeshellarg(...), $this->site->addresses())),
            '@PIN@' => $this->site->pin->map(escapeshellarg(...))->getOrElse("''"),
            '@JOURNAL_KEY@' => escapeshellarg($this->journalKeyDigest),
            '@ORDER_KEY@' => escapeshellarg($this->orderKey),
            '@OWNER@' => escapeshellarg($this->ownerId),
            '@OWNER_NAME@' => $this->quoted($this->ownerName),
            '@MAC_ARM@' => escapeshellarg($program->digestOf(ProgramSystem::MacArm)),
            '@MAC_INTEL@' => escapeshellarg($program->digestOf(ProgramSystem::MacIntel)),
            '@LINUX_ARM@' => escapeshellarg($program->digestOf(ProgramSystem::LinuxArm)),
            '@LINUX_INTEL@' => escapeshellarg($program->digestOf(ProgramSystem::LinuxIntel)),
        ];
    }

    /**
     * The text as one word of the shell with each letter kept, which `escapeshellarg` drops outside its locale. Each
     * `@` is quoted by itself, so no mark that is filled in later can stand in it.
     */
    private function quoted(string $text): string
    {
        return "'".str_replace(["'", '@'], ["'\\''", "'@'"], $text)."'";
    }
}
