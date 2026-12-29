<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use Domain\Machines\Dto\ScriptParts;
use Domain\Machines\Enums\ProgramSystem;
use Domain\Machines\Models\MachineOffer;
use Illuminate\Filesystem\Filesystem;

/**
 * The line a user pastes on a machine, and the script it fetches. The line names the digest of the script, so nothing
 * runs before it was checked, and ends with the code, which stands neither in the address nor in the script.
 */
final readonly class ProcessLine
{
    private const string SCRIPT = 'domain/Machines/resources/terminal/run-processes.sh';

    /**
     * What curl takes before the pin of a journal whose certificate it does not know.
     */
    private const string PIN_FLAGS = " --noproxy '*' --proto '=https' --insecure --pinnedpubkey ";

    public function __construct(private Filesystem $files) {}

    /**
     * The script of the line with this number.
     */
    public function scriptOf(ScriptParts $parts): string
    {
        $program = $parts->program;
        $values = [
            '@NUMBER@' => $parts->number,
            '@VERSION@' => $program->version,
            '@ADDRESSES@' => implode(' ', array_map(escapeshellarg(...), $parts->site->addresses())),
            '@PIN@' => $parts->site->pin->map(escapeshellarg(...))->getOrElse("''"),
            '@JOURNAL_KEY@' => escapeshellarg($parts->journalKeyDigest),
            '@ORDER_KEY@' => escapeshellarg($parts->orderKey),
            '@MAC_ARM@' => escapeshellarg($program->digestOf(ProgramSystem::MacArm)),
            '@MAC_INTEL@' => escapeshellarg($program->digestOf(ProgramSystem::MacIntel)),
            '@LINUX_ARM@' => escapeshellarg($program->digestOf(ProgramSystem::LinuxArm)),
            '@LINUX_INTEL@' => escapeshellarg($program->digestOf(ProgramSystem::LinuxIntel)),
            '@NO_CODE@' => escapeshellarg(__('machines.script_no_code')),
            '@UNSUPPORTED@' => escapeshellarg(__('machines.script_unsupported')),
            '@UNREACHABLE@' => escapeshellarg(__('machines.script_unreachable')),
            '@CHANGED@' => escapeshellarg(__('machines.script_changed')),
        ];

        return strtr($this->files->get(base_path(self::SCRIPT)), $values);
    }

    /**
     * The command that fetches the script of the line, checks it and runs it with the code. On the own network the
     * certificate is unknown, so it brings the pin, also for this first download.
     */
    public function commandOf(MachineOffer $offer): string
    {
        $address = $offer->address.route('machines.script', $offer->id, absolute: false);
        $digest = hash('sha256', $offer->script);

        $fetch = 'f=$(mktemp) && curl -q -fsS';

        foreach ($offer->pin as $pin) {
            $fetch .= self::PIN_FLAGS.escapeshellarg($pin);
        }

        $run = $offer->oneTimeCode()->map(static fn (string $code): string => 'sh "$f" '.$code)->getOrElse('sh "$f" ');

        return $fetch.' -o "$f" '.$address
            .' && echo "'.$digest.'  $f" | { shasum -a 256 -c - 2> /dev/null || sha256sum -c -; } && '.$run;
    }
}
