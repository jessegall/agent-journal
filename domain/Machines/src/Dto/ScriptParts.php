<?php

declare(strict_types=1);

namespace Domain\Machines\Dto;

use App\Engine\Data\JournalDto;
use Domain\Machines\Enums\ProgramSystem;

/**
 * What the script of one line holds: its number, where it leads, the program it may run and both keys of the journal.
 */
final class ScriptParts extends JournalDto
{
    public function __construct(
        public readonly string $number,
        public readonly MachineSite $site,
        public readonly SealedProgram $program,
        public readonly string $journalKeyDigest,
        public readonly string $orderKey,
    ) {}

    /**
     * What stands in place of each mark of the shell script that installs the program.
     *
     * @return array<string, int|string>
     */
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
            '@MAC_ARM@' => escapeshellarg($program->digestOf(ProgramSystem::MacArm)),
            '@MAC_INTEL@' => escapeshellarg($program->digestOf(ProgramSystem::MacIntel)),
            '@LINUX_ARM@' => escapeshellarg($program->digestOf(ProgramSystem::LinuxArm)),
            '@LINUX_INTEL@' => escapeshellarg($program->digestOf(ProgramSystem::LinuxIntel)),
            '@NO_CODE@' => escapeshellarg(__('machines.script_no_code')),
            '@UNSUPPORTED@' => escapeshellarg(__('machines.script_unsupported')),
            '@UNREACHABLE@' => escapeshellarg(__('machines.script_unreachable')),
            '@CHANGED@' => escapeshellarg(__('machines.script_changed')),
        ];
    }
}
