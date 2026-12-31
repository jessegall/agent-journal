<?php

declare(strict_types=1);

namespace Domain\Terminals\Models;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use Domain\Terminals\Dto\TerminalScreen;
use Domain\Terminals\Enums\TerminalMenuState;
use Domain\Terminals\Resources\TerminalMenuResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A menu of a program the journal did not know, kept once for the whole journal with the line that was chosen for it.
 *
 * @property string $id
 * @property string $program
 * @property string $name
 * @property list<string> $lines
 * @property bool $has_whole_question
 * @property TerminalMenuState $state
 * @property ClearableOption<int> $chosen_line
 * @property Carbon $asked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $program, string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('terminal_menus')]
final class TerminalMenu extends RootModel implements Prunable
{
    /**
     * The setting that holds how many menus are kept.
     */
    public const string KEPT = 'terminals.menus_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 500;

    /**
     * How long, in minutes, an agent may take to choose; after that its worker was lost.
     */
    private const int CHOICE_MINUTES = 3;

    /**
     * {@inheritDoc}
     */
    protected $attributes = ['chosen_line' => Option::NONE];

    /**
     * {@inheritDoc}
     *
     * @column lines list<string>
     * @column chosen_line \App\Engine\Options\ClearableOption<int>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'lines' => 'array',
            'has_whole_question' => 'boolean',
            'state' => TerminalMenuState::class,
            'chosen_line' => ClearableOption::class,
            'asked_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps the menu as one an agent is asked about, or asks again for one whose agent was lost; false when it is kept
     * already, so nobody pays for it twice.
     */
    public static function startAsking(string $program, TerminalScreen $screen): bool
    {
        $now = now();

        $added = self::query()->insertOrIgnore([
            'id' => new self()->newUniqueId(),
            'program' => $program,
            'name' => $screen->name,
            'lines' => json_encode($screen->maskedMenu(), JSON_THROW_ON_ERROR),
            'has_whole_question' => $screen->hasWholeQuestion(),
            'state' => TerminalMenuState::Asked->value,
            'asked_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $added === 1 || self::query()->named($program, $screen->name)
            ->where('state', TerminalMenuState::Asked)
            ->where('asked_at', '<', now()->subMinutes(self::CHOICE_MINUTES))
            ->update(['asked_at' => $now]) === 1;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the line an agent chose.
     */
    public function chooseLine(int $line): void
    {
        $this->chosen_line = new Some($line);
        $this->state = TerminalMenuState::Chosen;

        $this->save();
    }

    /**
     * Keeps that the chosen line helped.
     */
    public function markSolved(): void
    {
        $this->state = TerminalMenuState::Solved;

        $this->save();
    }

    /**
     * Leaves the menu to a person from now on.
     */
    public function leaveToPerson(): void
    {
        $this->state = TerminalMenuState::Person;

        $this->save();
    }

    // ----------[ Predicates ]----------

    /**
     * Whether an agent may still give its choice.
     */
    public function isBeingAsked(): bool
    {
        return $this->state->is(TerminalMenuState::Asked)
            && $this->asked_at->isAfter(now()->subMinutes(self::CHOICE_MINUTES));
    }

    // ----------[ Getters ]----------

    /**
     * The number of the line to take; none while there is no choice, or when a person has to answer.
     *
     * @return Option<int>
     */
    public function lineToTake(): Option
    {
        return $this->chosen_line->filter(fn (): bool => $this->isChosen());
    }

    /**
     * {@inheritDoc}
     *
     * @return ModelQuery<self>
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::query()->orderByDesc('id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): TerminalMenuResource
    {
        return TerminalMenuResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Whether a line was chosen, also one that solved the menu.
     */
    private function isChosen(): bool
    {
        return $this->state->is(TerminalMenuState::Chosen) || $this->state->is(TerminalMenuState::Solved);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the menus to the one of the program with the name.
     *
     * @param  Builder<static>  $query
     * @param  string  $program
     * @param  string  $name
     */
    #[Scope]
    protected function named(Builder $query, string $program, string $name): void
    {
        $query->where('program', $program)->where('name', $name);
    }
}
