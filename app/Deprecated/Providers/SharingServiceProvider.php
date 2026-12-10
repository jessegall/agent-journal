<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Http\ChildPages\ChildPageRegistry;
use App\Deprecated\Http\Layouts\Share\SharePageLayout;
use App\Deprecated\Http\Pages\Resolvers\ShareDataResolver;
use App\Deprecated\Http\Pages\Share\ShareAuditPage;
use App\Deprecated\Http\Pages\Share\ShareDetailsPage;
use App\Deprecated\Providers\Concerns\LoadsCoreRoutes;
use App\Deprecated\Sharing\Contracts\ShareGatewayProvider;
use App\Deprecated\Sharing\Support\Gateways\NgrokGateway;
use App\Deprecated\Sharing\Support\Gateways\TunlerGateway;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Sharing\Support\ShareGatewayRegistry;
use App\Deprecated\Support\ProjectCode;
use Illuminate\Console\Command;
use Illuminate\Support\ServiceProvider;

/**
 * Keeps one registry of share gateways for the application's life, filled at boot from the journal's own gateways and
 * the domains that declare ShareGatewayProvider, binds the live share status and the owner's share policy, registers
 * the sharing policies, and loads the share routes and console commands.
 *
 * @deprecated
 */
final class SharingServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->app->scoped(ShareDataResolver::class);
        $this->app->singleton(ShareGatewayRegistry::class);

        $this->app->singleton(ShareRecordRegistry::class);
    }

    public function boot(ShareGatewayRegistry $gateways, DomainRegistry $domains, ChildPageRegistry $children): void
    {
        $this->registerCoreGateways($gateways);
        $this->registerSharePages($children);

        $this->registerDomainGateways($domains, $gateways);

        // Every domain booted first, so the morph map names the link types the share records give.
        $this->app->booted(fn () => $this->registerShareRecords($domains));

        $this->commands(ProjectCode::in(ProjectCode::consoleCommandFolder(dirname(__DIR__)).'/Sharing', Command::class));
        $this->loadCoreRoutes('sharing/sharing.php');
    }

    private function registerCoreGateways(ShareGatewayRegistry $gateways): void
    {
        $gateways->register(TunlerGateway::KEY, TunlerGateway::class);
        $gateways->register(NgrokGateway::KEY, NgrokGateway::class);
    }

    private function registerSharePages(ChildPageRegistry $children): void
    {
        $children->add(SharePageLayout::class, ShareDetailsPage::class);
        $children->add(SharePageLayout::class, ShareAuditPage::class);
    }

    private function registerDomainGateways(DomainRegistry $domains, ShareGatewayRegistry $gateways): void
    {
        foreach ($domains->all() as $entry) {
            $offered = $entry->provided(ShareGatewayProvider::class)
                ->map(fn (ShareGatewayProvider $domain) => $domain->shareGateways())
                ->getOrElse([]);

            foreach ($offered as $key => $gatewayClass) {
                $gateways->register($key, $gatewayClass);
            }
        }
    }

    private function registerShareRecords(DomainRegistry $domains): void
    {
        $records = $this->app->make(ShareRecordRegistry::class);

        foreach ($domains->all() as $entry) {
            foreach ($entry->shareRecords() as $registration) {
                $records->register($registration);
            }
        }

        $records->validateRelations();
    }
}
