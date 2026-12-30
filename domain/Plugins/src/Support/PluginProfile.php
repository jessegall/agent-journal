<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Enums\ToolType;
use Domain\Plugins\Dto\PluginProfileDescription;
use Domain\Profiles\Contracts\ShippedProfile;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * A profile a plugin brings: its agents have the plugin's tools and only what the plugin says they may do.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class PluginProfile implements ShippedProfile
{
    public function __construct(
        private string $pluginKey,
        private string $pluginName,
        private PluginProfileDescription $declared,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function broughtBy(): string
    {
        return $this->pluginName;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return "plugin:{$this->pluginKey}:{$this->declared->key}";
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return $this->declared->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return $this->declared->description;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function brief(): string
    {
        if ($this->declared->skills === []) {
            return $this->declared->description;
        }

        $names = array_map(static fn (string $file): string => basename($file, '.md'), $this->declared->skills);

        return $this->briefPrompt($names);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function access(): ProfileAccessData
    {
        $types = [ToolType::Skill];

        if ($this->declared->allows(PluginProfileDescription::READS_FILES)) {
            $types[] = ToolType::Read;
        }

        if ($this->declared->allows(PluginProfileDescription::EDITS_FILES)) {
            $types[] = ToolType::Write;
        }

        $commits = $this->declared->allows(PluginProfileDescription::COMMITS);

        if ($commits) {
            $types[] = ToolType::Shell;
        }

        return ProfileAccessData::from([
            'tools' => $types,
            'journalTools' => array_map(fn (string $id): string => "{$this->pluginKey}_{$id}", $this->declared->tools),
            'onlyCommits' => $commits,
        ]);
    }

    /**
     * The brief that names the skills of the profile.
     *
     * @param  list<string>  $names
     * @return string
     */
    private function briefPrompt(array $names): string
    {
        return __('plugins.prompts.profile.brief', [
            'description' => $this->declared->description,
            'skills' => implode(', ', $names),
        ]);
    }
}
