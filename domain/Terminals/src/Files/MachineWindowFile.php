<?php

declare(strict_types=1);

namespace Domain\Terminals\Files;

use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * Packages the connected machine's window with the same menu files the Journal command uses.
 */
final readonly class MachineWindowFile
{
    private const array SHARED = [
        'lib/texts.sh',
        'lib/menu.sh',
        'lib/machine-process.sh',
        'menu-state.jq',
        'screen-fill.jq',
        'screen-draw.jq',
        'screen-plain.jq',
        'screen-plain-answer.jq',
        'screen-plain-input.jq',
        'texts.tsv',
        'browser/open-page.json',
    ];

    private const array SCREENS = [
        'offline/machine-home.json',
        'offline/machine-window.json',
        'offline/machine-confirmation.json',
        'offline/machine-updates.json',
    ];

    public function __construct(
        private Filesystem $files,
        #[Config('app.name')]
        private string $name,
        #[Config('app.url')]
        private string $origin,
    ) {}

    /**
     * The files of the window installed when the user connects a machine.
     *
     * @return array<string, string>
     */
    public function contents(): array
    {
        $contents = [];
        $shared = base_path('resources/terminal');
        $terminal = base_path('domain/Terminals/resources/terminal');

        foreach (self::SHARED as $file) {
            $contents[$file] = $this->files->get("{$shared}/{$file}");
        }

        foreach (self::SCREENS as $file) {
            $contents[$file] = $this->files->get("{$terminal}/{$file}");
        }

        $contents['window.json'] = json_encode($this->values(), JSON_THROW_ON_ERROR);

        return $contents;
    }

    /**
     * The installation label, settings address when it can be opened remotely, and on-machine texts.
     *
     * @return array<string, string>
     */
    private function values(): array
    {
        $texts = [
            'no_agents',
            'background',
            'background_title',
            'background_consequence',
            'stop',
            'stop_title',
            'stop_consequence',
            'stop_agent',
            'running',
            'not_running',
            'limit_prompt',
            'new_version',
        ];

        $values = [
            'journal' => $this->name,
            'offline_label' => __('terminals.machines.offline'),
        ];

        foreach ($texts as $key) {
            $values[$key] = __("terminals.machines.window.{$key}");
        }

        if (str_starts_with($this->origin, 'https://')) {
            $values['settings'] = rtrim($this->origin, '/').'/settings/machines';
        }

        return $values;
    }
}
