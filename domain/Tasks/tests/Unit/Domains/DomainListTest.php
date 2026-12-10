<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Unit\Domains;

use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use App\Providers\DomainEventServiceProvider;
use App\Support\Files\Contracts\FileService;
use Domain\Comments\CommentsDomain;
use Domain\Tasks\TasksDomain;
use Tests\Deprecated\TestCase;

final class DomainListTest extends TestCase
{
    /**
     * Every installed domain, since the test reads the whole registry.
     */
    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 5));
    }

    public function test_the_registry_holds_exactly_the_approved_domains(): void
    {
        $registry = $this->app->make(DomainRegistry::class);

        $actual = array_map(fn (DomainEntry $entry) => $entry->name, $registry->all());
        $this->assertSame(
            [
                'Scripts',
                'Profiles',
                'Comments',
                'Tasks',
                'Plans',
                'Documents',
                'Chat',
                'Memory',
                'Rules',
                'Sequences',
                'Questions',
                'Reminders',
                'Integrations',
                'Reporting',
                'Problems',
            ],
            $actual,
        );

        $this->assertStringEndsWith('/domain/Plans/src', $registry->get('Plans')->folder);
        $this->assertSame([TasksDomain::class], $registry->get('Plans')->requires);
        $this->assertSame([CommentsDomain::class], $registry->get('Tasks')->requires);
    }

    public function test_listeners_are_discovered_only_in_the_domain_and_core_listener_folders(): void
    {
        $registry = $this->app->make(DomainRegistry::class);
        $paths = new DomainEventServiceProvider($this->app)->discoverEventsWithin();

        foreach ($registry->listenerFolders() as $folder) {
            $this->assertContains($folder, $paths);
        }

        $this->assertContains(app_path('Messages/Listeners'), $paths);
        $this->assertNotContains(app_path('Bus/Attributes/Listeners'), $paths);
    }

    public function test_a_domain_switch_says_whether_it_hides_pages_or_only_agent_tools(): void
    {
        $switches = $this->app->make(DomainRegistry::class)->domainSwitches($this->app->make(FileService::class));
        $hintOf = fn (string $domain) => $switches->of($domain)->get()->description();

        $this->assertSame(
            [
                DomainRegistry::PAGES_SWITCH_HINT,
                DomainRegistry::PAGES_SWITCH_HINT,
                DomainRegistry::PAGES_SWITCH_HINT,
                DomainRegistry::TOOLS_SWITCH_HINT,
            ],
            [$hintOf('Plans'), $hintOf('Chat'), $hintOf('Reminders'), $hintOf('Memory')],
        );
    }
}
