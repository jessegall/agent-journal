<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\DomainRegistry;
use App\Http\Pages\Setups\Contracts\SetupOption;
use App\Http\Pages\Setups\Contracts\SetupOptionProvider;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Illuminate\Contracts\Container\Container;

/**
 * Reads the ways to connect a project from every domain that offers one.
 */
final readonly class SetupOptionReader
{
    public function __construct(private DomainRegistry $domains, private Container $container) {}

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
     * Every way to connect a project the enabled domains offer.
     *
     * @return list<SetupOption>
     */
    private function setupOptions(): array
    {
        $classes = $this->domains->classesOf(SetupOptionProvider::class, self::optionsOf(...));

        return array_map($this->container->make(...), $classes);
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
