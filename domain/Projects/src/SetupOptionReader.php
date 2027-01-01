<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\Contracts\Journal;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Support\ElsewhereCard;
use Domain\Projects\Contracts\SetupOption;
use Domain\Projects\Http\Dialogs\CodeProjectDialog;
use Override;

/**
 * Reads the ways to connect a project from every domain that offers one, in the order the domains are enabled.
 */
final readonly class SetupOptionReader implements Contracts\SetupOptionReader
{
    public function __construct(
        private Journal $journal,
        private ElsewhereCard $elsewhere,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function options(): array
    {
        $options = [];

        foreach ($this->ways() as $way) {
            foreach ($way->option() as $option) {
                $options[] = $option;
            }
        }

        return $options;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dialogOptions(): array
    {
        return array_map(static fn (SetupOption $option): SetupOptionData => $option->dialogOption(), $this->ways());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addProjectOptions(): array
    {
        $own = array_filter($this->ways(), static fn (SetupOption $way): bool => ! $way->isInDocker());
        $cards = array_values(array_map(static fn (SetupOption $way): SetupOptionData => $way->dialogOption(), $own));

        return [...$cards, $this->dockerOption()];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeOptions(): array
    {
        $inDocker = array_filter($this->ways(), static fn (SetupOption $way): bool => $way->isInDocker());

        return array_values(array_map(static fn (SetupOption $way): SetupOptionData => $way->codeOption(), $inDocker));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function projectListWays(): array
    {
        $offered = array_filter(
            $this->ways(),
            static fn (SetupOption $way): bool => $way->projectListOption()->isDefined(),
        );

        return array_values($offered);
    }

    /**
     * Every way to connect a project that works where the user is.
     *
     * @return list<SetupOption>
     */
    private function ways(): array
    {
        $ways = $this->journal->extensions()->implementing(SetupOption::class)->make();

        return array_values(array_filter($ways, static fn (SetupOption $way): bool => $way->isOffered()));
    }

    /**
     * The card that asks where the code is, named as the choice of Docker is elsewhere.
     */
    private function dockerOption(): SetupOptionData
    {
        $card = $this->elsewhere->card();
        $dialog = DialogReferenceData::to(CodeProjectDialog::class);

        return SetupOptionData::opening($dialog, 'docker', Icon::Server, $card->label, $card->line);
    }
}
