<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Installers\Dto\InstallerCode;
use App\Engine\Options\Option;
use Domain\Machines\Data\ProgramTextsData;
use Domain\Machines\Dto\MachineSite;
use Domain\Machines\Dto\SealedProgram;
use Domain\Machines\Dto\ScriptParts;
use Domain\Machines\Enums\ProgramSystem;
use Domain\Machines\Models\MachineOffer;
use Illuminate\Filesystem\Filesystem;

/**
 * The command a user pastes on a machine that runs processes, and the script behind it. On the home network the
 * command pins the key of the journal's port, so nothing but the journal gives the script.
 */
final readonly class ProcessLine
{
    private const string SCRIPT = 'domain/Machines/resources/terminal/run-processes.sh';

    private const string REFUSED = 'domain/Machines/resources/terminal/refused-line.sh';

    private const string LIBRARY = 'scripts/lib/jq.sh';

    private const string TEXTS = 'resources/machines/texts.json';

    /**
     * The files that draw the screens, by the folder each is shipped in.
     */
    private const array SCREENS = [
        'resources/terminal' => [
            'lib/texts.sh',
            'lib/menu.sh',
            'menu-state.jq',
            'screen-fill.jq',
            'screen-draw.jq',
            'screen-plain.jq',
            'screen-plain-answer.jq',
            'screen-plain-input.jq',
            'texts.tsv',
        ],
        'domain/Machines/resources/terminal' => [
            'offline/machine-choice.json',
            'offline/machine-connected.json',
            'offline/machine-install.json',
            'offline/machine-setup.json',
            'offline/machine-stop.json',
        ],
    ];

    /**
     * The word that ends each file the script writes, which no line of those files is.
     */
    private const string END = 'JOURNAL_FILE';

    public function __construct(private Filesystem $files) {}

    /**
     * The script of the line with this number, without its code.
     */
    public function scriptOf(ScriptParts $parts): string
    {
        return strtr($this->files->get(base_path(self::SCRIPT)), [
            ...$parts->placeholders(),
            ...$this->lengthsOf($parts->program),
            ...$this->words(),
            '@LINE@' => escapeshellarg($this->lineOf($parts->site)),
            '@LIBRARY@' => $this->files->get(base_path(self::LIBRARY)),
            '@SCREENS@' => $this->screens(),
        ]);
    }

    /**
     * The script of a line with its code in it.
     */
    public function withCode(string $script, InstallerCode $code): string
    {
        return strtr($script, ['@CODE@' => escapeshellarg($code->code)]);
    }

    /**
     * The script that only says what became of the line and what to do.
     */
    public function refusal(string $title): string
    {
        return strtr($this->files->get(base_path(self::REFUSED)), [
            '@TITLE@' => escapeshellarg($title),
            '@HINT@' => escapeshellarg(__('machines.script_hint_new')),
        ]);
    }

    /**
     * The command that fetches the script of the line and runs it.
     */
    public function commandOf(MachineOffer $offer): string
    {
        $address = $offer->address.route('installer.show', $offer->oneTimeCode()->get(), absolute: false);
        $pin = Option::fromValue($offer->pin->getOrElse(null));

        return MachineSite::fetching($address, $pin);
    }

    /**
     * The commands that write each file of the screens into the folder the script names.
     */
    private function screens(): string
    {
        $written = [];

        foreach (self::SCREENS as $folder => $names) {
            foreach ($names as $name) {
                $contents = rtrim($this->files->get(base_path("{$folder}/{$name}")), "\n");

                $written[] = "    cat > \"\$1/{$name}\" << '".self::END."'\n{$contents}\n".self::END;
            }
        }

        return implode("\n", $written);
    }

    /**
     * The length of the program of each system, for its percentage.
     *
     * @param  SealedProgram  $program
     * @return array<string, int>
     */
    #[KeyedByName('each mark of the script')]
    private function lengthsOf(SealedProgram $program): array
    {
        return [
            '@MAC_ARM_BYTES@' => $this->files->size($program->fileOf(ProgramSystem::MacArm)),
            '@MAC_INTEL_BYTES@' => $this->files->size($program->fileOf(ProgramSystem::MacIntel)),
            '@LINUX_ARM_BYTES@' => $this->files->size($program->fileOf(ProgramSystem::LinuxArm)),
            '@LINUX_INTEL_BYTES@' => $this->files->size($program->fileOf(ProgramSystem::LinuxIntel)),
        ];
    }

    /**
     * What the screens say this machine will do, with the name of the journal it does it for.
     */
    private function lineOf(MachineSite $site): string
    {
        $address = parse_url($site->fallback->getOrElse($site->origin), PHP_URL_HOST);

        return __('machines.script_line', ['address' => $address]);
    }

    /**
     * The texts the script shows and looks for, each as one word of the shell.
     *
     * @return array<string, string>
     */
    #[KeyedByName('each mark of the script')]
    private function words(): array
    {
        $program = ProgramTextsData::from($this->files->json(base_path(self::TEXTS)));

        return array_map(escapeshellarg(...), [
            '@ASK_ATTENDED@' => $program->askAttended,
            '@ASK_BY_ITSELF@' => $program->askByItself,
            '@ASK_LOGIN@' => $program->askLogin,
            '@OTHER_JOURNAL@' => $program->otherJournal,
            '@INVALID@' => $program->invalid,
            '@COMPARE@' => $program->compare,
            '@PRESS@' => $program->press,
            '@CONNECTED@' => $program->connected,
            '@KEEP_OPEN@' => $program->keepOpen,
            '@STARTED@' => $program->started,
            '@STARTED_LINE@' => __('machines.script_starts_at_login'),
            '@START_AGAIN@' => __('machines.script_start_again'),
            '@LINE_EXPIRED@' => $program->lineExpired,
            '@UNREACHABLE_AGAIN@' => $program->unreachable,
            '@CLOCK_WRONG@' => $program->clockWrong,
            '@DOCKER_MISSING@' => $program->dockerMissing,
            '@DOCKER_OFF@' => $program->dockerOff,
            '@STEP_PROGRAM@' => __('machines.script_step_program'),
            '@STEP_CHECK@' => __('machines.script_step_check'),
            '@STEP_CONNECT@' => __('machines.script_step_connect'),
            '@CANCELLED@' => __('machines.script_cancelled'),
            '@CHANGED@' => __('machines.script_changed'),
            '@EXPIRED@' => __('machines.script_expired'),
            '@FAILED@' => __('machines.script_failed'),
            '@HINT_NEW@' => __('machines.script_hint_new'),
            '@HINT_RETRY@' => __('machines.script_hint_retry'),
            '@GETS_JQ@' => __('machines.script_jq'),
            '@JQ_MISSING@' => __('machines.script_jq_missing'),
            '@TERMINAL@' => __('machines.script_terminal'),
            '@UNREACHABLE@' => __('machines.script_unreachable'),
            '@UNSUPPORTED@' => __('machines.script_unsupported'),
        ]);
    }
}
