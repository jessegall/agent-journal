<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Docker\BuildCacheCeiling;
use App\Engine\Docker\UnusedImageCleaner;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\QueryLimit;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\DriverReleaseLog;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Machine\MachineShares;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Presence\Jobs\SetStaleActorsOffline;
use App\Engine\Publishing\AutomaticPublishing;
use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Engine\RequestLog\Queries\QueryRecorder;
use App\Engine\Sessions\Models\DriverImage;
use App\Engine\Sessions\Models\DriverRunFileChange;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Settings\Enums\CodeTheme;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Sharing\PublicLinks;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\ProcessSupervisor;
use App\Engine\Storage\StorageLimit;
use App\Engine\SystemLog\Models\SystemLogEntry;
use App\Engine\Updates\NetworkAddress;
use App\Engine\Updates\UpdateFolder;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Cache\Repository;

/**
 * Every setting the listed domains declare, by its key.
 */
final class SettingDeclarationRegistry
{
    /**
     * The declarations of the engine by key, in the parts that were looked in, gathered once per request; their labels
     * follow the request's language.
     *
     * @var array<int, array<string, SettingDeclaration>>
     */
    private array $ofEngine = [];

    /**
     * Those of each domain that was looked in, by key.
     *
     * @var array<class-string<Domain>, array<string, SettingDeclaration>>
     */
    private array $byDomain = [];

    public function __construct(
        private readonly DomainRegistry $domains,
        #[Config('journal.developer.hot_reload')]
        private readonly bool $isHotReloadOn,
        private readonly MachineShares $shares,
        private readonly StoredSettingValues $chosen,
        #[Config('app.name')]
        private readonly string $installedName,
        private readonly AppEnvironment $environment,
        private readonly NetworkAddress $network,
        private readonly AccountProviderRegistry $providers,
        private readonly BuildCacheCeiling $buildCache,
        private readonly Repository $cache,
    ) {}

    /**
     * The declaration of the setting, none when no domain declares it.
     *
     * @param  string  $key
     * @return Option<SettingDeclaration>
     */
    public function find(string $key): Option
    {
        $plain = $this->findOfEngine($key, [$this->plainSettings(...)]);

        if ($plain->isDefined()) {
            return $plain;
        }

        foreach ($this->domains->domains() as $domain) {
            $this->byDomain[$domain::class] ??= array_column(self::settingsOf($domain), null, 'key');

            foreach (Option::fromArraysValue($this->byDomain[$domain::class], $key) as $declaration) {
                return new Some($declaration);
            }
        }

        return $this->findOfEngine($key, [
            1 => $this->network->declarations(...),
            2 => $this->resourceSettings(...),
        ]);
    }

    /**
     * The declaration of the engine in the first of the parts that has it; a part is gathered only when it is looked in.
     *
     * @param  string  $key
     * @param  array<int, Closure(): list<SettingDeclaration>>  $parts
     * @return Option<SettingDeclaration>
     */
    private function findOfEngine(string $key, array $parts): Option
    {
        foreach ($parts as $place => $settings) {
            $this->ofEngine[$place] ??= array_column($settings(), null, 'key');

            foreach (Option::fromArraysValue($this->ofEngine[$place], $key) as $declaration) {
                return new Some($declaration);
            }
        }

        return new None();
    }

    /**
     * Forgets the values read and the declarations gathered, after a setting changed: one default can follow the value of
     * another setting.
     */
    public function forget(): void
    {
        $this->chosen->forget();

        $this->ofEngine = [];
    }

    /**
     * Every declared setting, those of the journal itself first.
     *
     * @return list<SettingDeclaration>
     */
    public function all(): array
    {
        $perDomain = array_map(self::settingsOf(...), $this->domains->domains());

        return array_merge($this->engineSettings(), ...$perDomain);
    }

    /**
     * The settings for the memory of Docker and of the agents in it; none where the memory of the machine is not known.
     *
     * @return list<SettingDeclaration>
     */
    private function memorySettings(): array
    {
        $settings = [];

        foreach ($this->shares->calculatedTotalBytes() as $totalBytes) {
            $default = intdiv($totalBytes, MachineShares::MEGABYTE);

            $settings[] = new SettingDeclaration(
                MachineShares::TOTAL,
                __('core.engine.settings.declaration_registry.engine_settings.docker_memory'),
                __('core.engine.settings.declaration_registry.engine_settings.docker_memory_description'),
                SettingGroup::Resources,
                SettingType::Number,
                default: $default,
                unit: new Some(__('core.engine.settings.declaration_registry.engine_settings.megabytes')),
            );
        }

        foreach ($this->shares->division() as $division) {
            $default = intdiv($division->agentBytes(), MachineShares::MEGABYTE);

            $settings[] = new SettingDeclaration(
                MachineShares::AGENT_MEMORY,
                __('core.engine.settings.declaration_registry.engine_settings.agent_memory'),
                __('core.engine.settings.declaration_registry.engine_settings.agent_memory_description'),
                SettingGroup::Resources,
                SettingType::Number,
                default: $default,
                unit: new Some(__('core.engine.settings.declaration_registry.engine_settings.megabytes')),
            );
        }

        return $settings;
    }

    /**
     * The settings the engine's own parts read, in the order the pages show them.
     *
     * @return list<SettingDeclaration>
     */
    private function engineSettings(): array
    {
        return [
            ...$this->installationSettings(),
            ...$this->network->declarations(),
            ...self::keptSettings(),
            ...$this->resourceSettings(),
            ...$this->processSettings(),
            ...$this->modelLevelSettings(),
        ];
    }

    /**
     * The level and the reach of each model a provider has, which each model declares itself.
     *
     * @return list<SettingDeclaration>
     */
    private function modelLevelSettings(): array
    {
        $settings = [];

        foreach ($this->providers->all() as $provider) {
            foreach ($provider->models()->leveled() as $model) {
                $settings[] = $model->levelSetting();
                $settings[] = $model->reachSetting();
            }
        }

        return $settings;
    }

    /**
     * Those that say themselves what holds when nobody chose a value, so gathering them reads nothing.
     *
     * @return list<SettingDeclaration>
     */
    private function plainSettings(): array
    {
        return [
            ...$this->installationSettings(),
            ...self::keptSettings(),
            ...$this->processSettings(),
            ...$this->modelLevelSettings(),
        ];
    }

    /**
     * How the journal itself is called, updates and publishes.
     *
     * @return list<SettingDeclaration>
     */
    private function installationSettings(): array
    {
        return [
            SettingDeclaration::text(
                InstallationName::SETTING,
                __('core.engine.settings.declaration_registry.engine_settings.journal_name'),
                __('core.engine.settings.declaration_registry.engine_settings.journal_name_description'),
                SettingGroup::System,
                $this->installedName,
            ),
            SettingDeclaration::switch(
                PublicLinks::ON_SETTING,
                __('core.engine.settings.declaration_registry.engine_settings.public_links'),
                __('core.engine.settings.declaration_registry.engine_settings.public_links_description'),
                SettingGroup::System,
            ),
            new SettingDeclaration(
                CodeTheme::SETTING,
                __('core.engine.settings.declaration_registry.engine_settings.code_theme'),
                __('core.engine.settings.declaration_registry.engine_settings.code_theme_description'),
                SettingGroup::Appearance,
                SettingType::Choice,
                default: CodeTheme::IslandsDark->value,
                isForUsers: true,
                choices: CodeTheme::choices(...),
            ),
            SettingDeclaration::switch(
                UpdateFolder::AUTOMATIC,
                __('core.engine.settings.declaration_registry.engine_settings.update_automatically'),
                __('core.engine.settings.declaration_registry.engine_settings.update_description'),
                SettingGroup::System,
            ),
            SettingDeclaration::switch(
                UpdateFolder::CLEAR_BUILD_CACHE,
                __('core.engine.settings.declaration_registry.engine_settings.clear_build_cache'),
                __('core.engine.settings.declaration_registry.engine_settings.clear_build_cache_description'),
                SettingGroup::System,
            ),
            SettingDeclaration::switch(
                AutomaticPublishing::SETTING,
                __('core.engine.settings.declaration_registry.engine_settings.publish_automatically'),
                __('core.engine.settings.declaration_registry.engine_settings.publish_automatically_description'),
                SettingGroup::System,
            ),
        ];
    }

    /**
     * How many rows are kept of what grows by itself, and when an agent counts as offline.
     *
     * @return list<SettingDeclaration>
     */
    private static function keptSettings(): array
    {
        return [
            new SettingDeclaration(
                DriverRunHookCall::KEPT,
                __('core.engine.settings.declaration_registry.engine_settings.hook_calls_kept'),
                __('core.engine.settings.declaration_registry.engine_settings.hook_calls_kept_description'),
                SettingGroup::System,
                SettingType::Number,
                default: DriverRunHookCall::KEPT_DEFAULT,
            ),
            new SettingDeclaration(
                DriverRunFileChange::KEPT,
                __('core.engine.settings.declaration_registry.engine_settings.file_changes_kept'),
                __('core.engine.settings.declaration_registry.engine_settings.file_changes_kept_description'),
                SettingGroup::System,
                SettingType::Number,
                default: DriverRunFileChange::KEPT_DEFAULT,
            ),
            new SettingDeclaration(
                Process::KEPT,
                __('core.engine.settings.declaration_registry.engine_settings.processes_kept'),
                __('core.engine.settings.declaration_registry.engine_settings.processes_kept_description'),
                SettingGroup::System,
                SettingType::Number,
                default: Process::KEPT_DEFAULT,
            ),
            SettingDeclaration::switch(
                DriverReleaseLog::SWITCH,
                __('core.engine.settings.declaration_registry.engine_settings.newest_drivers'),
                __('core.engine.settings.declaration_registry.engine_settings.newest_drivers_description'),
                SettingGroup::System,
                isOnByDefault: true,
            ),
            new SettingDeclaration(
                DriverImage::KEPT,
                __('core.engine.settings.declaration_registry.engine_settings.image_builds_kept'),
                __('core.engine.settings.declaration_registry.engine_settings.image_builds_kept_description'),
                SettingGroup::System,
                SettingType::Number,
                default: DriverImage::KEPT_DEFAULT,
            ),
            new SettingDeclaration(
                UnusedImageCleaner::RETENTION,
                __('core.engine.settings.declaration_registry.engine_settings.image_retention'),
                __('core.engine.settings.declaration_registry.engine_settings.image_retention_description'),
                SettingGroup::System,
                SettingType::Number,
                default: UnusedImageCleaner::RETENTION_DEFAULT,
                unit: new Some(__('core.engine.settings.declaration_registry.engine_settings.days')),
            ),
            new SettingDeclaration(
                RequestLogEntry::KEPT,
                __('core.engine.settings.declaration_registry.engine_settings.request_log_kept'),
                __('core.engine.settings.declaration_registry.engine_settings.request_log_kept_description'),
                SettingGroup::RequestLog,
                SettingType::Number,
                default: RequestLogEntry::KEPT_DEFAULT,
            ),
            SettingDeclaration::switch(
                QueryRecorder::SWITCH,
                __('core.engine.settings.declaration_registry.engine_settings.records_queries'),
                __('core.engine.settings.declaration_registry.engine_settings.records_queries_description'),
                SettingGroup::RequestLog,
            ),
            new SettingDeclaration(
                ExtensionVersion::KEPT,
                __('core.engine.settings.declaration_registry.engine_settings.looks_kept'),
                __('core.engine.settings.declaration_registry.engine_settings.looks_kept_description'),
                SettingGroup::System,
                SettingType::Number,
                default: ExtensionVersion::KEPT_DEFAULT,
            ),
            new SettingDeclaration(
                SystemLogEntry::KEPT,
                __('core.engine.settings.declaration_registry.engine_settings.system_log_kept'),
                __('core.engine.settings.declaration_registry.engine_settings.system_log_kept_description'),
                SettingGroup::SystemLog,
                SettingType::Number,
                default: SystemLogEntry::KEPT_DEFAULT,
            ),
            new SettingDeclaration(
                SetStaleActorsOffline::OFFLINE_AFTER_MINUTES,
                __('core.engine.settings.declaration_registry.engine_settings.agent_offline'),
                __('core.engine.settings.declaration_registry.engine_settings.agent_offline_description'),
                SettingGroup::System,
                SettingType::Number,
                default: SetStaleActorsOffline::OFFLINE_AFTER_MINUTES_DEFAULT,
                unit: new Some(__('core.engine.settings.declaration_registry.engine_settings.minutes')),
            ),
        ];
    }

    /**
     * What agents and their commands may use; their defaults follow from the memory and the processors of the machine.
     *
     * @return list<SettingDeclaration>
     */
    private function resourceSettings(): array
    {
        $default = $this->shares->commandsAtOnce()->getOrElse(ProcessQueue::DEFAULT_LIMIT);

        $long = $this->chosen->find(ProcessQueue::LIMIT)
            ->map(static fn (SettingValue $chosen): int => (int) $chosen->value)
            ->getOrElse($default);

        return [
            ...$this->memorySettings(),
            new SettingDeclaration(
                StorageLimit::SETTING,
                __('core.engine.settings.declaration_registry.engine_settings.storage_limit'),
                __('core.engine.settings.declaration_registry.engine_settings.storage_limit_description'),
                SettingGroup::Storage,
                SettingType::Number,
                default: new StorageLimit($this->cache)->defaultGigabytes(),
                unit: new Some(__('core.engine.settings.declaration_registry.engine_settings.gigabytes')),
            ),
            new SettingDeclaration(
                BuildCacheCeiling::SETTING,
                __('core.engine.settings.declaration_registry.engine_settings.build_cache_limit'),
                __('core.engine.settings.declaration_registry.engine_settings.build_cache_limit_description'),
                SettingGroup::Resources,
                SettingType::Number,
                default: $this->buildCache->defaultMegabytes(),
                unit: new Some(__('core.engine.settings.declaration_registry.engine_settings.megabytes')),
            ),
            new SettingDeclaration(
                DriverLauncher::OPEN_MINUTES,
                __('core.engine.settings.declaration_registry.engine_settings.agent_ready'),
                __('core.engine.settings.declaration_registry.engine_settings.agent_ready_description'),
                SettingGroup::Resources,
                SettingType::Number,
                default: DriverLauncher::OPEN_MINUTES_DEFAULT,
                unit: new Some(__('core.engine.settings.declaration_registry.engine_settings.minutes')),
            ),
            new SettingDeclaration(
                MachineShares::AGENTS_AT_ONCE,
                __('core.engine.settings.declaration_registry.engine_settings.agents_at_once'),
                __('core.engine.settings.declaration_registry.engine_settings.agents_at_once_description'),
                SettingGroup::Resources,
                SettingType::Number,
                default: $this->shares->agentsAtOnce(),
            ),
            new SettingDeclaration(
                ProcessQueue::LIMIT,
                __('core.engine.settings.declaration_registry.engine_settings.processes_at_once'),
                __('core.engine.settings.declaration_registry.engine_settings.processes_at_once_description', [
                    'count' => $default,
                ]),
                SettingGroup::Resources,
                SettingType::Number,
                default: $default,
            ),
            new SettingDeclaration(
                ProcessQueue::SHORT_LIMIT,
                __('core.engine.settings.declaration_registry.engine_settings.short_processes_at_once'),
                __('core.engine.settings.declaration_registry.engine_settings.short_processes_at_once_description'),
                SettingGroup::Resources,
                SettingType::Number,
                default: ProcessQueue::SHORT_PER_LONG * $long,
            ),
            SettingDeclaration::switch(
                ProcessQueue::WAITS_FOR_MEMORY,
                __('core.engine.settings.declaration_registry.engine_settings.processes_wait_for_memory'),
                __('core.engine.settings.declaration_registry.engine_settings.processes_wait_for_memory_description'),
                SettingGroup::Resources,
                isOnByDefault: true,
            ),
            SettingDeclaration::switch(
                HealthAlert::SHOWN_ABOVE_PAGES,
                __('core.engine.settings.declaration_registry.engine_settings.health_bar'),
                __('core.engine.settings.declaration_registry.engine_settings.health_bar_description'),
                SettingGroup::Resources,
            ),
            SettingDeclaration::switch(
                ProcessQueue::WAITS_FOR_PROCESSOR,
                __('core.engine.settings.declaration_registry.engine_settings.processes_wait_for_processor'),
                __('core.engine.settings.declaration_registry.engine_settings.processes_wait_for_processor_description'),
                SettingGroup::Resources,
                isOnByDefault: true,
            ),
        ];
    }

    /**
     * When a process is looked at or stopped, and what holds in development.
     *
     * @return list<SettingDeclaration>
     */
    private function processSettings(): array
    {
        return [
            new SettingDeclaration(
                ProcessQueue::WARN_AFTER_MINUTES,
                __('core.engine.settings.declaration_registry.engine_settings.process_line_warning'),
                __('core.engine.settings.declaration_registry.engine_settings.process_line_warning_description'),
                SettingGroup::System,
                SettingType::Number,
                default: ProcessQueue::WARN_AFTER_MINUTES_DEFAULT,
                unit: new Some(__('core.engine.settings.declaration_registry.engine_settings.minutes')),
            ),
            new SettingDeclaration(
                ProcessSupervisor::REVIEW_EVERY_MINUTES,
                __('core.engine.settings.declaration_registry.engine_settings.background_command_ask'),
                __('core.engine.settings.declaration_registry.engine_settings.background_command_ask_description'),
                SettingGroup::System,
                SettingType::Number,
                default: ProcessSupervisor::REVIEW_EVERY_MINUTES_DEFAULT,
                unit: new Some(__('core.engine.settings.declaration_registry.engine_settings.minutes')),
            ),
            new SettingDeclaration(
                ProcessSupervisor::STOP_IDLE_AFTER_MINUTES,
                __('core.engine.settings.declaration_registry.engine_settings.idle_command_stop'),
                __('core.engine.settings.declaration_registry.engine_settings.idle_command_stop_description'),
                SettingGroup::System,
                SettingType::Number,
                default: ProcessSupervisor::STOP_IDLE_AFTER_MINUTES_DEFAULT,
                unit: new Some(__('core.engine.settings.declaration_registry.engine_settings.minutes')),
            ),
            new SettingDeclaration(
                ProcessSupervisor::STOP_AFTER_MINUTES,
                __('core.engine.settings.declaration_registry.engine_settings.background_command_stop'),
                __('core.engine.settings.declaration_registry.engine_settings.background_command_stop_description'),
                SettingGroup::System,
                SettingType::Number,
                default: ProcessSupervisor::STOP_AFTER_MINUTES_DEFAULT,
                unit: new Some(__('core.engine.settings.declaration_registry.engine_settings.minutes')),
            ),
            new SettingDeclaration(
                UpdateFolder::HOT_RELOAD,
                __('core.engine.settings.declaration_registry.engine_settings.hot_reload'),
                __('core.engine.settings.declaration_registry.engine_settings.hot_reload_description'),
                SettingGroup::Developer,
                SettingType::Switch,
                default: $this->isHotReloadOn,
                isForUsers: true,
            ),
            new SettingDeclaration(
                QueryLimit::SWITCH,
                __('core.engine.settings.declaration_registry.engine_settings.limit_query_records'),
                __('core.engine.settings.declaration_registry.engine_settings.limit_query_records_description'),
                SettingGroup::Developer,
                SettingType::Switch,
                default: $this->environment->refusesMistakes(),
                isForUsers: true,
            ),
            SettingDeclaration::switch(
                ProviderHookProtocol::SHOW_CONTEXT,
                __('core.engine.settings.declaration_registry.engine_settings.show_context'),
                __('core.engine.settings.declaration_registry.engine_settings.show_context_description'),
                SettingGroup::Developer,
            ),
        ];
    }

    /**
     * The settings one domain declares.
     *
     * @param  Domain  $domain
     * @return list<SettingDeclaration>
     */
    private static function settingsOf(Domain $domain): array
    {
        return $domain->settings();
    }
}
