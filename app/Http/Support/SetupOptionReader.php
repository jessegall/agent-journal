<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\DomainObjectResolver;
use App\Http\Data\ProjectChoiceData;
use App\Http\Pages\Setups\Contracts\SetupOption;
use App\Http\Pages\Setups\Contracts\SetupOptionProvider;
use App\Http\Pages\Setups\Data\SetupOptionData;

/**
 * Reads the ways to connect a project from every domain that offers one.
 */
final readonly class SetupOptionReader
{
    public function __construct(private DomainObjectResolver $objects) {}

    /**
     * The card of every way to connect a project, in the order the domains are enabled.
     *
     * @return list<SetupOptionData>
     */
    public function options(): array
    {
        return array_map(self::optionOf(...), $this->setupOptions());
    }

    /**
     * The card of every way to connect a project in the add project dialog, in the order the domains are enabled.
     *
     * @return list<SetupOptionData>
     */
    public function dialogOptions(): array
    {
        return array_map(self::dialogOptionOf(...), $this->setupOptions());
    }

    /**
     * The items a list of projects to start in ends with to connect a project, from each way it does not offer already.
     *
     * @return list<ProjectChoiceData>
     */
    public function projectListChoices(): array
    {
        $choices = [];

        foreach ($this->setupOptions() as $option) {
            foreach ($option->projectListChoice() as $choice) {
                $choices[] = $choice;
            }
        }

        return $choices;
    }

    /**
     * Every way to connect a project the enabled domains offer.
     *
     * @return list<SetupOption>
     */
    private function setupOptions(): array
    {
        $options = $this->objects->objectsOf(SetupOptionProvider::class, self::optionsOf(...));

        return array_values(array_filter($options, self::isOffered(...)));
    }

    /**
     * The ways to connect a project the domain offers.
     *
     * @param  SetupOptionProvider  $domain
     * @return list<class-string<SetupOption>>
     */
    private static function optionsOf(SetupOptionProvider $domain): array
    {
        return $domain->setupOptions();
    }

    /**
     * Whether the way is offered now.
     */
    private static function isOffered(SetupOption $option): bool
    {
        return $option->isOffered();
    }

    /**
     * The way's card in the setup.
     */
    private static function optionOf(SetupOption $option): SetupOptionData
    {
        return $option->option();
    }

    /**
     * The way's card in the add project dialog.
     */
    private static function dialogOptionOf(SetupOption $option): SetupOptionData
    {
        return $option->dialogOption();
    }
}
