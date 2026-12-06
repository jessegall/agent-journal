<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Bus\Contracts\CommandRefusal;
use App\Bus\Contracts\Refusals\StartRefusal;
use App\Console\Commands\GenerateClientManifest;
use App\CorePages;
use App\Domains\DomainRegistry;
use App\Http\Contracts\InstalledVersion as InstalledVersionContract;
use App\Http\Contracts\LivePageProps as LivePagePropsContract;
use App\Http\Contracts\ProtectedViewInvalidator as ProtectedViewsContract;
use App\Http\InstallationChanges;
use App\Http\InstallationFaults;
use App\Http\InstalledVersion;
use App\Http\LivePageProps;
use App\Http\Navigation\AddressRoutes;
use App\Http\Navigation\Contracts\AddressRoutes as AddressRoutesContract;
use App\Http\Navigation\Contracts\ClientOwnerAvailability as ClientOwnerAvailabilityContract;
use App\Http\Navigation\Contracts\DeclaredPages as DeclaredPagesContract;
use App\Http\Navigation\Contracts\DraftBuilderRegistry as DraftProducersContract;
use App\Http\Navigation\Contracts\NavigationBuilder as NavigationRecordsContract;
use App\Http\Navigation\Contracts\RecordMenuBuilder as RecordMenusContract;
use App\Http\Navigation\DeclaredPages;
use App\Http\Navigation\Support\ClientOwnerAvailability;
use App\Http\Navigation\Support\DraftBuilderRegistry;
use App\Http\Navigation\Support\NavigationBuilder;
use App\Http\Navigation\Support\RecordMenuBuilder;
use App\Http\ProtectedViewInvalidator;
use App\Http\Responses\PageActionResponses;
use App\Http\Sharing\ShellPropsRegistry;
use App\Http\Sharing\WebReadProps;
use App\Http\UserChannel;
use App\Inboxes\Contracts\InboxMemberRoutes;
use App\Notifications\Contracts\Refusals\FieldRefusal;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Sessions\Policies\PresencePolicy;
use App\Settings\Contracts\SettingsAccessPolicy;
use App\Settings\OwnerSettingsAccess;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\Support\ClientDeclarations;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use App\Support\PageChangeBroadcastLog;
use App\Support\PageComponents;
use App\Support\RefusalReason;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Illuminate\View\FileViewFinder;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Registers the browser routes, Web's own pages and every declared page and action of the installed domains among
 * them, and the private channel sign-in, the only place that does. It also names the saved layout for links and limits
 * it to the signed-in user each time the model boots.
 */
final class WebServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->bindPageReads();

        $this->bindPageAccess();

        $this->bindPageDeclarations();
    }

    public function boot(
        ShellPropsRegistry $shellProps,
        BroadcastManager $broadcast,
        Dispatcher $events,
        Router $router,
        ExceptionHandler $exceptions,
        PageActionResponses $responses,
        PolicyCatalogue $policies,
        InboxMemberRoutes $memberRoutes,
    ): void {
        $shellProps->add(WebReadProps::class);
        $this->registerAccess($policies, $memberRoutes);
        $this->renderRefusals($exceptions, $responses);
        $this->callAfterResolving(Schedule::class, $this->scheduleInstallationRead(...));

        $this->loadWebPages();

        $this->commands([GenerateClientManifest::class]);

        $this->registerPresenceBroadcast($broadcast);

        $events->listen(JobProcessing::class, [PageChangeBroadcastLog::class, 'record']);
    }

    /**
     * Who may edit presence, and the one shell route an inbox member may open: a record's context menu, which admits
     * it again per menu.
     */
    private function registerAccess(PolicyCatalogue $policies, InboxMemberRoutes $memberRoutes): void
    {
        $presence = new PolicyDefinition(PresencePolicy::class, [AccessType::Edit]);
        $policies->register('Core', $presence);
        $memberRoutes->openExact('records.menu');
    }

    /**
     * Whether a page of the signed-in session asked for a JSON answer, as a partial reload does.
     */
    private static function isSessionJsonRequest(Request $request): bool
    {
        return $request->expectsJson() && $request->hasSession();
    }

    /**
     * Back to the page with the refusal's code; a refusal of the whole command is also shown as a notice.
     *
     * @param  array<string, string>  $errors
     */
    private static function refusedRedirect(
        PageActionResponses $responses,
        string $code,
        array $errors,
    ): RedirectResponse {
        if (! array_key_exists('command', $errors)) {
            return $responses->backWith(CommandRefusal::CODE_FLASH_KEY, $code);
        }

        return $responses->backWithAndNotice(CommandRefusal::CODE_FLASH_KEY, $code, $errors['command']);
    }

    /**
     * @return array<string, string>
     */
    private static function fieldErrorOf(CommandRefusal $refusal): array
    {
        if ($refusal instanceof FieldRefusal) {
            return [$refusal->field() => $refusal->fieldError()];
        }

        return [self::fieldOf($refusal) => $refusal->getMessage()];
    }

    /**
     * The form field a refusal is shown under: a start refusal's own next step names it, every other refusal is the
     * whole command's.
     */
    private static function fieldOf(CommandRefusal $refusal): string
    {
        if ($refusal instanceof StartRefusal) {
            return $refusal->reason()->remedy()->type->field();
        }

        return 'command';
    }

    /**
     * A refused command is a form error on a web page, with its stable code flashed beside it, and on a browser's JSON
     * request its code, message and fields with its status. Refused input and an expired sign-in answer a JSON caller
     * the same way. The text names no class and holds no trace.
     */
    private function scheduleInstallationRead(Schedule $schedule): void
    {
        $schedule->call(fn (InstallationChanges $changes) => $changes->observe())
            ->name('observe installation changes')
            ->everyTenSeconds()
            ->withoutOverlapping(1);
    }

    private function renderRefusals(ExceptionHandler $exceptions, PageActionResponses $responses): void
    {
        if (! $exceptions instanceof Handler) {
            return;
        }

        $exceptions->renderable(function (
            Throwable $failure,
            Request $request,
        ) use ($responses): JsonResponse|RedirectResponse|Response|null {
            if (! $failure instanceof CommandRefusal || $failure instanceof ValidationException) {
                return null;
            }

            $reason = RefusalReason::of($failure);

            if ($request->expectsJson()) {
                return $this->refusalReply($reason->code, $failure->getMessage(), [], $reason->status);
            }

            // A refused read answers with its status: sent back, it would read the same page and be refused again.
            if ($request->isMethodSafe()) {
                return new Response($failure->getMessage(), $reason->status);
            }

            $errors = self::fieldErrorOf($failure);
            $redirect = self::refusedRedirect($responses, $reason->code, $errors);

            return $redirect->withErrors($errors);
        });

        // A coded refusal of a read, such as a page cursor that no longer fits, answers with its own status, so a
        // partial reload receives why its read was refused.
        $exceptions->renderable(function (Throwable $refused, Request $request): JsonResponse|Response|null {
            if (! $refused instanceof CodedRefusal || ! $request->hasSession() || $refused instanceof CommandRefusal) {
                return null;
            }

            $status = $refused->refusalCode()->status();

            if ($request->expectsJson()) {
                return $this->refusalReply($refused->refusalCode()->value, $refused->getMessage(), [], $status);
            }

            return new Response($refused->getMessage(), $status);
        });

        $exceptions->renderable($this->invalidInputReply(...));

        $exceptions->renderable(function (AuthenticationException $expired, Request $request): JsonResponse|null {
            if (! self::isSessionJsonRequest($request)) {
                return null;
            }

            return $this->refusalReply('signed-out', $expired->getMessage(), [], 401);
        });
    }

    /**
     * @param  array<string, string>  $fields
     */
    private function refusalReply(string $code, string $message, array $fields, int $status): JsonResponse
    {
        return new JsonResponse(['code' => $code, 'message' => $message, 'fields' => (object) $fields], $status);
    }

    private function installationFaults(): InstallationFaults
    {
        $files = $this->app->make(FileService::class);
        $path = FilePath::in(RootFolder::Project, (string) config('journal.installation.faults'));
        $logger = $this->app->make(LoggerInterface::class);

        return new InstallationFaults($files, $path, $logger);
    }

    private function pageComponents(Application $app): PageComponents
    {
        $declarations = $app->make(ClientDeclarations::class);
        $paths = $app['config']->get('inertia.pages.paths');
        $extensions = $app['config']->get('inertia.pages.extensions');
        $finder = new FileViewFinder($app['files'], $paths, $extensions);

        return new PageComponents($declarations, $finder, $app->make(FileService::class), $app->basePath());
    }

    /**
     * A refused input of a session's JSON request as its first message for each field; other requests render as usual.
     */
    private function invalidInputReply(ValidationException $refused, Request $request): JsonResponse|null
    {
        if (! self::isSessionJsonRequest($request)) {
            return null;
        }

        $fields = array_map(fn (array $messages) => (string) reset($messages), $refused->errors());

        return $this->refusalReply('invalid-input', $refused->getMessage(), $fields, 422);
    }

    private function bindPageReads(): void
    {
        $this->app->bind(NavigationRecordsContract::class, NavigationBuilder::class);
        $this->app->bind(RecordMenusContract::class, RecordMenuBuilder::class);
        $this->app->singleton(DraftBuilderRegistry::class);
        $this->app->alias(DraftBuilderRegistry::class, DraftProducersContract::class);
        $this->app->bind(InstalledVersionContract::class, InstalledVersion::class);
        $this->app->bind(ProtectedViewsContract::class, ProtectedViewInvalidator::class);
        $this->app->bind(LivePagePropsContract::class, LivePageProps::class);
    }

    private function bindPageAccess(): void
    {
        $this->app->bind(InstallationFaults::class, $this->installationFaults(...));

        $this->app->bind(ClientOwnerAvailabilityContract::class, ClientOwnerAvailability::class);
        $this->app->bind(SettingsAccessPolicy::class, OwnerSettingsAccess::class);
    }

    private function bindPageDeclarations(): void
    {
        $this->app->singleton(
            ClientDeclarations::class,
            fn ($app) => ClientDeclarations::check(
                $app->make(DomainRegistry::class)->clientOwners(...CorePages::declarations()),
            ),
        );

        $this->app->bind(DeclaredPagesContract::class, DeclaredPages::class);
        $this->app->bind(AddressRoutesContract::class, AddressRoutes::class);

        // Inertia's page check reads the declared components, and the guest layout through its usual finder.
        $this->app->bind('inertia.view-finder', $this->pageComponents(...));
    }

    private function loadWebPages(): void
    {
        $this->loadCoreRoutes('web/web.php');

        foreach ([
            'web',
            'connections',
            'processes',
            'profiles',
            'scripts',
            'settings',
            'setups',
            'sharing',
        ] as $area) {
            $this->loadCoreRoutes("{$area}/pages.php");
        }
    }

    private function registerPresenceBroadcast(BroadcastManager $broadcast): void
    {
        // The channel sign-in runs behind the same session, sign-in and user checks as every page.
        $broadcast->routes(['middleware' => ['web', 'auth', 'journal.user']]);

        $broadcast->channel(UserChannel::PATTERN, UserChannel::class);
    }
}
