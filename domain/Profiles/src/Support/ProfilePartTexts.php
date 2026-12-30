<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Domains\ShippedText;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Http\Pages\Contracts\ShippedPartTexts;
use Domain\Profiles\Contracts\ProfileSkillReader;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Override;

/**
 * The parts of one profile as a user reads them, with names in place of keys and ids.
 */
final readonly class ProfilePartTexts implements ShippedPartTexts
{
    /**
     * @param  AccountProviderRegistry  $providers
     * @param  ToolkitsApi  $toolkits
     * @param  ProfileGrantRegistry  $grants
     * @param  Journal  $journal
     * @param  array<string, string>  $skillNames  the name of each skill by its id
     */
    public function __construct(
        private AccountProviderRegistry $providers,
        private ToolkitsApi $toolkits,
        private ProfileGrantRegistry $grants,
        private Journal $journal,
        private array $skillNames = [],
    ) {}

    /**
     * The same texts for the skills the profile holds or could hold.
     *
     * @param  string  $profileId
     * @param  list<string>  $originalIds  the skills of the originals it was copied from
     * @return self
     */
    public function forProfile(string $profileId, array $originalIds = []): self
    {
        $names = [];

        foreach ($this->journal->extensions()->implementing(ProfileSkillReader::class)->make() as $reader) {
            $skills = $reader->read($profileId, $originalIds);

            foreach ([...$skills->chosen, ...$skills->available, ...$skills->everyAgent] as $skill) {
                $names[$skill->value] = $skill->label;
            }
        }

        return new self($this->providers, $this->toolkits, $this->grants, $this->journal, $names);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shownAs(string $part, string $value): string
    {
        return match ($part) {
            'driver' => $this->providers->of($value)->label(),
            'choices' => $this->choiceLines($value),
            'skills' => $this->skillLines($value),
            'access' => $this->accessLines($value),
            'requirements' => $this->requirementLines($value),
            'image' => $this->imageName($value),
            'instructions' => implode("\n", json_decode($value, true)),
            'main_agent' => $value === ShippedText::of(true) ? __('core.shipped.yes') : __('core.shipped.no'),
            default => $value,
        };
    }

    /**
     * A line for each driver with its model and effort.
     */
    private function choiceLines(string $value): string
    {
        $lines = [];

        foreach (json_decode($value, true) as $choice) {
            $provider = $this->providers->of($choice['driver']);
            $model = $provider->models()->labelOf($choice['model']);
            $effort = $provider->models()->effortLabelOf($choice['effort']);

            $lines[] = "{$provider->label()}: {$model} · {$effort}";
        }

        return implode("\n", $lines);
    }

    /**
     * A line for each skill, by its name.
     */
    private function skillLines(string $value): string
    {
        $unavailable = __('core.app_context.shell_menu.unavailable');
        $ids = json_decode($value, true);
        $names = array_map(fn (string $id): string => $this->skillNames[$id] ?? $unavailable, $ids);

        return implode("\n", $names);
    }

    /**
     * A line for each limit and permission the access holds.
     */
    private function accessLines(string $value): string
    {
        $access = ProfileAccessData::from(json_decode($value, true));
        $tools = array_map(static fn ($tool): string => $tool->label(), $access->tools);

        $lists = [
            self::wordOf('profile_access.tools') => $tools,
            self::wordOf('profile_access.journal_tools') => $access->journalTools,
            self::wordOf('profile_access.folders') => $access->folders,
            __('core.shipped.addresses') => $access->addressLabels(),
        ];

        $flags = [
            self::wordOf('profile_access.only_reads') => $access->onlyReads,
            self::wordOf('profile_started_agents.journal') => $access->canStartAgents,
            self::wordOf('profile_started_agents.native') => $access->canStartNativeAgents,
            __('core.shipped.opens_addresses') => $access->canOpenAddresses,
        ];

        foreach ($this->grants->all() as $key => $grant) {
            $chosen = $access->chosenOf($key);
            $options = array_column($grant->options($chosen), 'label', 'value');

            $unavailable = __('core.app_context.shell_menu.unavailable');

            $lists[$grant->label()] = array_map(
                static fn (string $id): string => $options[$id] ?? $unavailable,
                $chosen,
            );
        }

        $lines = array_keys(array_filter($flags));

        foreach (array_filter($lists) as $label => $items) {
            $lines[] = $label.': '.implode(', ', $items);
        }

        return implode("\n", $lines);
    }

    /**
     * A line for each check with its command.
     */
    private function requirementLines(string $value): string
    {
        $checks = json_decode($value, true);

        return implode(
            "\n",
            array_map(static fn (array $check): string => "{$check['name']}: {$check['command']}", $checks),
        );
    }

    /**
     * The name of the image, or a label when it is unavailable.
     */
    private function imageName(string $imageId): string
    {
        if ($imageId === WrittenText::EMPTY_TEXT) {
            return __('profiles.image.base');
        }

        return $this->toolkits->findById($imageId)->map(static fn ($image): string => $image->name)
            ->getOrElse(__('core.app_context.shell_menu.unavailable'));
    }

    /**
     * The words of the profile screens under the key.
     */
    private static function wordOf(string $key): string
    {
        return __("profiles.frontend.{$key}");
    }
}
