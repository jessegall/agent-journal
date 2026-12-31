<?php

declare(strict_types=1);

namespace App\Http\Screens\Console;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Extension;
use App\Engine\Domains\Contracts\NavigationCountSource;
use App\Engine\Domains\Contracts\NavigationRowSource;
use App\Engine\Domains\Journal;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\SetupClashReader;
use App\Engine\Options\Option;
use App\Http\Pages\PageObject;
use App\Http\Screens\CardObject;
use App\Http\Screens\PageClashReader;
use Illuminate\Console\Command;
use Illuminate\Routing\Router;
use Override;

/**
 * The first try of a new image, run with no database and no network. It gets this far only when the journal started
 * with its extensions, so it names those that are not here, the pages that share an address or a name, the setups
 * whose key is wrong, and the rows and numbers of the menu that are for no page.
 */
final class ExtensionBootCheck extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:check-extension {--installing= : the package being installed}';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.extensions.console.extension_boot_check.description'));
    }

    /**
     * Gives success when every installed extension is here and no page clashes with another.
     */
    public function handle(
        ExtensionList $extensions,
        Journal $journal,
        PageClashReader $clashes,
        SetupClashReader $setups,
        Router $router,
    ): int {
        $pages = $journal->pages();

        $problems = [
            ...$this->unfitOf($extensions, (string) $this->option('installing')),
            ...$this->missingOf($extensions->active()),
            ...$this->otherDomainsOf($extensions->active()),
            ...$clashes->clashesOf([
                ...$pages->implementing(PageObject::class)->names(),
                ...$pages->implementing(CardObject::class)->names(),
            ]),
            ...$setups->lines(),
            ...$this->unroutedRowsOf($journal->extensions()->implementing(NavigationRowSource::class)->make(), $router),
            ...$this->wrongNumbersOf(
                $journal->extensions()->implementing(NavigationCountSource::class)->make(),
                $router,
            ),
        ];

        foreach ($problems as $problem) {
            $this->line($problem);
        }

        if ($problems === []) {
            return self::SUCCESS;
        }

        return self::FAILURE;
    }

    /**
     * A line when the package being installed does not fit this version, which an install never takes.
     *
     * @param  ExtensionList  $extensions
     * @param  string  $package
     * @return list<string>
     */
    private function unfitOf(ExtensionList $extensions, string $package): array
    {
        $fault = $extensions->installedAs($package)->flatMap(
            static fn (InstalledExtension $entry): Option => $entry->leftOut,
        );

        return $fault->map(static fn (string $missing): array => [__(
            'core.screens.console.extension_boot_check.unfit_of',
            [
                'package' => $package,
                'missing' => $missing,
            ],
        )])->getOrElse([]);
    }

    /**
     * A line for each domain class of an extension that cannot be loaded.
     *
     * @param  list<InstalledExtension>  $active
     * @return list<string>
     */
    private function missingOf(array $active): array
    {
        $lines = [];

        foreach ($active as $one) {
            foreach ($one->missingDomains() as $domain) {
                $lines[] = __('core.screens.console.extension_boot_check.missing_of', [
                    'package' => $one->package,
                    'domain' => $domain,
                ]);
            }
        }

        return $lines;
    }

    /**
     * A line for each extension of several domains whose class is not here or lists other domains than were installed.
     *
     * @param  list<InstalledExtension>  $active
     * @return list<string>
     */
    private function otherDomainsOf(array $active): array
    {
        $lines = [];

        foreach ($active as $one) {
            foreach ($one->extensionClass() as $class) {
                if (! is_subclass_of($class, Extension::class) || ! $one->hasDomains($this->listedBy($class))) {
                    $lines[] = __('core.screens.console.extension_boot_check.other_domains_of', [
                        'package' => $one->package,
                        'extension' => $class,
                    ]);
                }
            }
        }

        return $lines;
    }

    /**
     * The domains the extension class lists.
     *
     * @param  class-string<Extension>  $class
     * @return list<class-string<Domain>>
     */
    private function listedBy(string $class): array
    {
        return app()->make($class)->domains();
    }

    /**
     * A line for each source of rows whose page with all of them is no route.
     *
     * @param  list<NavigationRowSource>  $sources
     * @param  Router  $router
     * @return list<string>
     */
    private function unroutedRowsOf(array $sources, Router $router): array
    {
        $unrouted = array_filter(
            $sources,
            static fn (NavigationRowSource $source): bool => ! $router->has($source->listRoute()),
        );

        return array_values(array_map(
            static fn (NavigationRowSource $source): string => __('core.screens.console.extension_boot_check.unrouted_rows_of', [
                'source' => $source->key(),
                'list_route' => $source->listRoute(),
            ]),
            $unrouted,
        ));
    }

    /**
     * A line for each page a source of numbers names that is no route, or that another source names too.
     *
     * @param  list<NavigationCountSource>  $sources
     * @param  Router  $router
     * @return list<string>
     */
    private function wrongNumbersOf(array $sources, Router $router): array
    {
        $routes = array_merge(
            [],
            ...array_map(static fn (NavigationCountSource $source): array => $source->routes(), $sources),
        );

        $unrouted = array_filter($routes, static fn (string $route): bool => ! $router->has($route));
        $twice = array_keys(array_filter(array_count_values($routes), static fn (int $count): bool => $count > 1));

        return [
            ...array_map(static fn (string $route): string => __('core.screens.console.extension_boot_check.wrong_numbers_of.a_number_for', ['route' => $route]), $unrouted),
            ...array_map(static fn (string $route): string => __('core.screens.console.extension_boot_check.wrong_numbers_of.two_sources_give', ['route' => $route]), $twice),
        ];
    }
}
