<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;

/**
 * What a new chat in a folder starts with as the journal command last showed it: the program, the account, the model
 * and the effort by their keys, each empty when none was chosen yet, and the choices with nothing chosen left out.
 */
final class StartSelection extends JournalDto
{
    /**
     * What the name of a tab's choice starts with among the values a screen carries, before the tab's key.
     */
    private const string TAB_PREFIX = 'tab-';

    /**
     * @param  string  $program
     * @param  string  $account
     * @param  string  $model
     * @param  string  $effort
     * @param  array<string, string>  $tabChoices
     * @param  bool  $canType  whether the terminal can type a waiting message into its program
     * @param  string  $folder  here to work in this folder, copy to work in a separate git worktree of it
     * @param  bool  $isGitRepository  whether the folder lies in a git repository
     * @param  Option<string>  $wake  the way a waiting message reaches the program; none when none was chosen
     * @param  Option<string>  $skip  on when the program starts without asking permission for each tool, off when it
     *                                asks; none when none was chosen
     * @param  Option<string>  $name  what the chat is called; none when the journal command names it
     */
    public function __construct(
        public readonly string $program,
        public readonly string $account,
        public readonly string $model,
        public readonly string $effort,
        public readonly array $tabChoices = [],
        public readonly bool $canType = true,
        public readonly string $folder = 'here',
        public readonly bool $isGitRepository = false,
        public readonly Option $wake = new None(),
        public readonly Option $skip = new None(),
        public readonly Option $name = new None(),
    ) {}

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
            $isTabChoice = is_string($value) && Option::fromText($value)->isDefined() && str_starts_with((string) $name, self::TAB_PREFIX);

            if ($isTabChoice) {
                $tabChoices[self::tabNamed((string) $name)] = $value;
            }
        }

        return $tabChoices;
    }

    /**
     * The same choices made in a terminal that can or cannot type into its program.
     */
    public function withCanType(bool $canType): self
    {
        return clone ($this, ['canType' => $canType]);
    }

    /**
     * What the agent runs on: the program of its account, its account, its model and its effort.
     */
    public static function ofAgent(Agent $agent, AccountProvider $provider): self
    {
        return self::from([
            'program' => $provider->key(),
            'account' => $agent->account_id,
            'model' => $agent->model->key(),
            'effort' => $agent->effort->key(),
        ]);
    }

    /**
     * Each choice by its name, with what was chosen on a tab under the tab's name; a choice that was not made is left out,
     * and git is there only for a folder in a git repository.
     *
     * @return array<string, string>
     */
    public function values(): array
    {
        $values = [
            'program' => $this->program,
            'account' => $this->account,
            'model' => $this->model,
            'effort' => $this->effort,
            'folder' => $this->folder,
        ];

        foreach ($this->wake as $wake) {
            $values['wake'] = $wake;
        }

        foreach ($this->skip as $skip) {
            $values['skip'] = $skip;
        }

        foreach ($this->name as $name) {
            $values['name'] = $name;
        }

        if ($this->isGitRepository) {
            $values['git'] = 'yes';
        }

        foreach ($this->tabChoices as $tab => $choice) {
            $values[self::TAB_PREFIX.$tab] = $choice;
        }

        return $values;
    }

    /**
     * The choices with one of them changed by its name.
     */
    public function with(string $name, string $value): self
    {
        return self::from([
            'program' => $this->program,
            'account' => $this->account,
            'model' => $this->model,
            'effort' => $this->effort,
            'tabChoices' => $this->tabChoices,
            'canType' => $this->canType,
            'folder' => $this->folder,
            'isGitRepository' => $this->isGitRepository,
            'wake' => $this->wake,
            'skip' => $this->skip,
            'name' => $this->name,
            $name => $value,
        ]);
    }

    /**
     * The choices with what was chosen on a tab.
     */
    public function withTabChoice(string $tab, string $choice): self
    {
        return clone ($this, ['tabChoices' => [...$this->tabChoices, $tab => $choice]]);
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
