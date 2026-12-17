<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\DomainObjectResolver;
use App\Http\Data\PageActionData;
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
     * The buttons New chat shows to connect a project, from each way that New chat does not offer already.
     *
     * @return list<PageActionData>
     */
    public function newChatActions(): array
    {
        $actions = [];

        foreach ($this->setupOptions() as $option) {
            foreach ($option->newChatAction() as $action) {
                $actions[] = $action;
            }
        }

        return $actions;
    }

    /**
     * Every way to connect a project the enabled domains offer.
     *
     * @return list<SetupOption>
     */
    private function setupOptions(): array
    {
        return $this->objects->objectsOf(SetupOptionProvider::class, self::optionsOf(...));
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
