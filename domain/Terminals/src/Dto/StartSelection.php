<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Terminals\Dto\Builders\StartSelectionBuilder;
use Domain\Terminals\Enums\StartFolder;
use Domain\Terminals\Enums\StartItem;

/**
 * What a new chat in a folder starts with as the journal command last showed it: the driver, the account, the model
 * and the effort by their keys, each none when none was chosen yet, and the choices with nothing chosen left out.
 */
#[Buildable]
final class StartSelection extends JournalDto
{
    use StartSelectionBuilder;

    /**
     * The account that stands for the driver's own login on the machine; the programs there send it too.
     */
    public const string MACHINE_LOGIN = 'local';

    /**
     * What the name of a tab's choice starts with among the values a screen carries, before the tab's key.
     */
    private const string TAB_PREFIX = 'tab-';

    /**
     * The choices that differ for each driver.
     */
    private const array OF_THE_DRIVER = ['account', 'model', 'effort'];

    /**
     * @param  array<string, string>  $tabChoices
     * @param  bool  $canType  whether the terminal can type a waiting message into its driver
     * @param  string  $folder  here to work in this folder, copy to work in a separate git worktree of it
     * @param  bool  $isGitRepository  whether the folder lies in a git repository
     * @param  Option<string>  $wake  the way a waiting message reaches the driver; none when none was chosen
     * @param  Option<string>  $skip  on when the driver starts without asking permission for each tool, off when it
     *                                asks; none when none was chosen
     * @param  Option<string>  $name  what the chat is called; none when the journal command names it
     * @param  Option<string>  $driver  the key of the driver; none when none was chosen
     * @param  Option<string>  $account  the id of the account; none when none was chosen
     * @param  Option<string>  $model  the key of the model; none when none was chosen
     * @param  Option<string>  $effort  the key of the effort; none when none was chosen
     * @param  Option<string>  $installed  the drivers the machine has, apart by commas; none when it does not say
     */
    public function __construct(
        public readonly array $tabChoices = [],
        public readonly bool $canType = true,
        public readonly string $folder = StartFolder::Here->value,
        public readonly bool $isGitRepository = false,
        public readonly Option $wake = new None(),
        public readonly Option $skip = new None(),
        public readonly Option $name = new None(),
        public readonly Option $driver = new None(),
        public readonly Option $account = new None(),
        public readonly Option $model = new None(),
        public readonly Option $effort = new None(),
        public readonly Option $installed = new None(),
    ) {}

    /**
     * The keys of the drivers the machine has; empty when it does not say.
     *
     * @return list<string>
     */
    public function installedDrivers(): array
    {
        return array_merge(...[...$this->installed->map(static fn (string $keys): array => explode(',', $keys))]);
    }

    /**
     * What was chosen on each tab, by the tab's key, read from the values a screen carried.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<string, string>
     */
    public static function tabChoicesIn(array $values): array
    {
        $tabChoices = [];

        foreach ($values as $name => $value) {
            $isTabChoice = is_string($value) && Option::fromValue($value)->isDefined() && str_starts_with(
                (string) $name,
                self::TAB_PREFIX,
            );

            if ($isTabChoice) {
                $tabChoices[self::tabNamed((string) $name)] = $value;
            }
        }

        return $tabChoices;
    }

    /**
     * What the agent runs on: the driver of its account, its account, its model and its effort.
     */
    public static function ofAgent(AgentContract $agent, AccountProvider $provider): self
    {
        return new self(
            driver: new Some($provider->key()),
            account: new Some($agent->accountId),
            model: new Some($agent->model->key()),
            effort: new Some($agent->effort->key()),
        );
    }

    /**
     * What was chosen for an agent to run on.
     */
    public static function ofChoice(UsedChoiceData $choice): self
    {
        return new self(
            driver: new Some($choice->provider),
            account: new Some($choice->accountId),
            model: new Some($choice->model),
            effort: new Some($choice->effort),
        );
    }

    /**
     * The choices read from the values a screen carried, as values() gives them; one left out or sent empty is not made.
     *
     * @param  array<array-key, mixed>  $values
     * @param  bool  $canType
     * @return self
     */
    public static function ofValues(array $values, bool $canType): self
    {
        return self::builder()
            ->driver(Option::fromArraysValue($values, 'driver'))
            ->account(Option::fromArraysValue($values, 'account'))
            ->model(Option::fromArraysValue($values, 'model'))
            ->effort(Option::fromArraysValue($values, 'effort'))
            ->installed(Option::fromArraysValue($values, 'installed'))
            ->wake(Option::fromArraysValue($values, 'wake'))
            ->tabChoices(self::tabChoicesIn($values))
            ->canType($canType)
            ->skip(Option::fromArraysValue($values, 'skip'))
            ->name(Option::fromArraysValue($values, 'name'))
            ->folder(Option::fromArraysValue($values, 'folder')->getOrElse(StartFolder::Here->value))
            ->isGitRepository(Option::fromArraysValue($values, 'git')->select('yes')->isDefined())
            ->build();
    }

    /**
     * The choices with the given ones changed, each under the name of its property.
     *
     * @param  array<string, mixed>  $changes
     * @return self
     */
    public function with(array $changes): self
    {
        return self::from([...get_object_vars($this), ...$changes]);
    }

    /**
     * The choices with the option chosen for the item. Another driver has no account, model or effort chosen yet.
     */
    public function choosing(StartItem $item, string $option): self
    {
        $cleared = $this->changesDriver($item, $option) ? self::OF_THE_DRIVER : [];

        return $this->with([
            ...array_fill_keys($cleared, new None()),
            $item->value => $option,
        ]);
    }

    /**
     * Whether the option chosen for the item is another driver than now.
     */
    private function changesDriver(StartItem $item, string $option): bool
    {
        return $item->is(StartItem::Driver) && $this->driver->select($option)->isEmpty();
    }

    /**
     * Each choice by its name, with what was chosen on a tab under the tab's name; a choice that was not made is left out,
     * and git is there only for a folder in a git repository.
     *
     * @return array<string, string>
     */
    public function values(): array
    {
        $choices = [
            'driver' => $this->driver,
            'account' => $this->account,
            'model' => $this->model,
            'effort' => $this->effort,
            'folder' => new Some($this->folder),
            'wake' => $this->wake,
            'skip' => $this->skip,
            'name' => $this->name,
            'installed' => $this->installed,
        ];

        $values = [];

        foreach ($choices as $name => $choice) {
            foreach ($choice as $value) {
                $values[$name] = $value;
            }
        }

        if ($this->isGitRepository) {
            $values['git'] = 'yes';
        }

        return [...$values, ...$this->tabValues()];
    }

    /**
     * What was chosen on each tab, under the tab's name.
     *
     * @return array<string, string>
     */
    private function tabValues(): array
    {
        $values = [];

        foreach ($this->tabChoices as $tab => $choice) {
            $values[self::TAB_PREFIX.$tab] = $choice;
        }

        return $values;
    }

    /**
     * What was chosen on a tab, if anything was.
     *
     * @param  string  $tab
     * @return Option<string>
     */
    public function tabChoice(string $tab): Option
    {
        return Option::fromArraysValue($this->tabChoices, $tab);
    }

    /**
     * The tab's key in the name of its choice.
     */
    private static function tabNamed(string $name): string
    {
        $length = strlen(self::TAB_PREFIX);

        return substr($name, $length);
    }
}
