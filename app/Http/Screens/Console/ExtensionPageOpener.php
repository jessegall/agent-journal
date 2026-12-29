<?php

declare(strict_types=1);

namespace App\Http\Screens\Console;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Extensions\Reading\ExtensionName;
use App\Engine\Extensions\Trial\SilentQueues;
use App\Http\Pages\PageObject;
use App\Http\Screens\Contracts\TriedPageSource;
use App\Http\Screens\PageRouteReader;
use App\Http\Screens\PageTry;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Contracts\Auth;
use Illuminate\Support\Str;
use Override;

/**
 * Opens the pages of a copy of the journal as the owner who approved the version: the home page, the settings, one of
 * each record a domain names, and each page of the extension that needs no record.
 */
final class ExtensionPageOpener extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:open-pages {version}';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.extensions.console.extension_page_opener.description'));
    }

    /**
     * Prints a line for each page that failed or could not be tried, and fails when one failed.
     */
    public function handle(
        SilentQueues $queues,
        ActorResolver $actors,
        Auth\Factory $auth,
        Journal $journal,
        PageRouteReader $routes,
        PageTry $pages,
    ): int {
        $queues->silence();

        $version = ExtensionVersion::query()->findOrFail((string) $this->argument('version'));
        $ownerId = (string) $version->approved_by_actor_id;
        $owner = $actors->actorOf($ownerId);

        $auth->guard('web')->setUser(User::query()->findOrFail($ownerId));

        $addresses = ['/', '/settings'];

        foreach ($journal->extensions()->implementing(TriedPageSource::class)->make() as $source) {
            array_push($addresses, ...$source->addressesFor($owner));
        }

        foreach (ExtensionName::of($version->extension->package) as $name) {
            array_push($addresses, ...$this->pagesOf($name, $journal, $routes));
        }

        return $this->openAll($addresses, $pages);
    }

    /**
     * The addresses of the extension's pages that need no record.
     *
     * @param  ExtensionName  $name
     * @param  Journal  $journal
     * @param  PageRouteReader  $routes
     * @return list<string>
     */
    private function pagesOf(ExtensionName $name, Journal $journal, PageRouteReader $routes): array
    {
        $addresses = [];

        foreach ($journal->pages()->implementing(PageObject::class)->names() as $page) {
            if (Str::startsWith($page, $name->namespaces())) {
                $addresses[] = $routes->routeOf($page)->path;
            }
        }

        return array_values(array_filter($addresses, static fn (string $path): bool => ! str_contains($path, '{')));
    }

    /**
     * @param  list<string>  $addresses
     * @param  PageTry  $pages
     * @return int
     */
    private function openAll(array $addresses, PageTry $pages): int
    {
        $code = self::SUCCESS;

        foreach ($addresses as $address) {
            $tried = $pages->open($address);

            if (! $tried->isTried) {
                $this->line(__('core.screens.console.extension_page_opener.open_all.line.untried', [
                    'address' => $tried->address,
                ]));
            }

            foreach ($tried->fault as $fault) {
                $this->line(__('core.screens.console.extension_page_opener.open_all.line.failed', [
                    'address' => $tried->address,
                    'fault' => $fault,
                ]));

                $code = self::FAILURE;
            }
        }

        return $code;
    }
}
