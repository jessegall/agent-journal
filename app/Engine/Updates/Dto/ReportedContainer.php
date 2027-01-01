<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * One container of the installation as the updater last reported it: its name, service, number, state, health, start
 * and restarts.
 */
final class ReportedContainer extends JournalDto
{
    /**
     * The state Docker gives a container that runs.
     */
    private const string RUNNING = 'running';

    /**
     * The service whose container holds those of the agents.
     */
    private const string AGENT_SERVICE = 'agent-docker';

    /**
     * The fields of one line of the report.
     */
    private const int FIELD_COUNT = 7;

    /**
     * What each service of the journal does, by the key of its text.
     */
    private const array ROLES = [
        'app' => 'core.pages.settings.services.roles.app',
        'artifact-viewer' => 'core.pages.settings.services.roles.artifact_viewer',
        'guest-chat' => 'core.pages.settings.services.roles.guest_chat',
        'tunnel' => 'core.pages.settings.services.roles.tunnel',
        'web' => 'core.pages.settings.services.roles.web',
        'hooks' => 'core.pages.settings.services.roles.hooks',
        'message-center' => 'core.pages.settings.services.roles.message_center',
        'file-edits' => 'core.pages.settings.services.roles.file_edits',
        'connections' => 'core.pages.settings.services.roles.connections',
        'demos' => 'core.pages.settings.services.roles.demos',
        'reverb' => 'core.pages.settings.services.roles.reverb',
        'scheduler' => 'core.pages.settings.services.roles.scheduler',
        'queue' => 'core.pages.settings.services.roles.queue',
        'turns' => 'core.pages.settings.services.roles.turns',
        'engine' => 'core.pages.settings.services.roles.engine',
        'images' => 'core.pages.settings.services.roles.images',
        'checks' => 'core.pages.settings.services.roles.checks',
        'copies' => 'core.pages.settings.services.roles.copies',
        'machine-connect' => 'core.pages.settings.services.roles.machine_connect',
        'network-door' => 'core.pages.settings.services.roles.network_door',
        'signins' => 'core.pages.settings.services.roles.signins',
        'long' => 'core.pages.settings.services.roles.long',
        'background' => 'core.pages.settings.services.roles.background',
        'credentials' => 'core.pages.settings.services.roles.credentials',
        'postgres' => 'core.pages.settings.services.roles.postgres',
        'redis' => 'core.pages.settings.services.roles.redis',
        'signals' => 'core.pages.settings.services.roles.signals',
        'signal-listener' => 'core.pages.settings.services.roles.signal_listener',
        'updater' => 'core.pages.settings.services.roles.updater',
        'test-redis' => 'core.pages.settings.services.roles.test_redis',
        'vite' => 'core.pages.settings.services.roles.vite',
        self::AGENT_SERVICE => 'core.pages.settings.services.roles.agent_docker',
    ];

    /**
     * @param  string  $name
     * @param  string  $service
     * @param  int  $number
     * @param  string  $state
     * @param  string  $startedAt
     * @param  int  $restarts
     * @param  Option<string>  $health  none for a container without a health check
     */
    public function __construct(
        public readonly string $name,
        public readonly string $service,
        public readonly int $number,
        public readonly string $state,
        public readonly string $startedAt,
        public readonly int $restarts,
        public readonly Option $health = new None(),
    ) {}

    /**
     * The container one tab-separated line of the report holds; none for a line that lacks a field.
     *
     * @param  string  $line
     * @return Option<self>
     */
    public static function ofLine(string $line): Option
    {
        $fields = explode("\t", $line);

        if (count($fields) < self::FIELD_COUNT) {
            return None::create();
        }

        [$name, $service, $number, $state, $health, $startedAt, $restarts] = $fields;

        $container = new self(
            ltrim($name, '/'),
            $service,
            (int) $number,
            $state,
            $startedAt,
            (int) $restarts,
            Option::fromValue($health),
        );

        return new Some($container);
    }

    /**
     * What the service of the container does; none for a service the journal does not know.
     *
     * @return Option<string>
     */
    public function role(): Option
    {
        return Option::fromArraysValue(self::ROLES, $this->service)->map(
            static fn (string $label): string => (string) __($label),
        );
    }

    /**
     * Whether the container runs the service.
     */
    public function runs(string $service): bool
    {
        return $this->isRunning() && $this->service === $service;
    }

    /**
     * Whether the containers of the agents run inside it.
     */
    public function holdsAgents(): bool
    {
        return $this->service === self::AGENT_SERVICE;
    }

    /**
     * Whether the container runs.
     */
    public function isRunning(): bool
    {
        return $this->state === self::RUNNING;
    }
}
