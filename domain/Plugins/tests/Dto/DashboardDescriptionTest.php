<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Dto;

use Domain\Plugins\Dto\DashboardDescription;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Exceptions\PluginRefused;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DashboardDescription::class)]
final class DashboardDescriptionTest extends EngineTestCase
{
    private const array DASHBOARD = [
        'title' => 'Words',
        'command' => ['sh', 'tools/dashboard.sh', '{input}'],
    ];

    public function test_a_plugin_declares_a_dashboard_with_its_command(): void
    {
        $dashboard = PluginManifest::fromJson(self::manifestWith([
            ...self::DASHBOARD,
            'everyMinutes' => 60,
        ]))->dashboard->get();

        $this->assertSame('Words', $dashboard->title);
        $this->assertSame(self::DASHBOARD['command'], $dashboard->command);
        $this->assertSame(60, $dashboard->everyMinutes->get());
        $this->assertFalse($dashboard->readsProject());
    }

    public function test_a_dashboard_is_made_by_itself_only_when_the_plugin_wants_that(): void
    {
        $manifest = PluginManifest::fromJson(self::manifestWith([
            ...self::DASHBOARD,
            'everyMinutes' => null,
        ]));

        $this->assertTrue($manifest->dashboard->get()->everyMinutes->isEmpty());
        $this->assertTrue(PluginManifest::fromJson(self::manifestWith(null))->dashboard->isEmpty());
    }

    public function test_a_dashboard_reads_the_project_with_the_permission_for_it(): void
    {
        $declared = [
            ...self::DASHBOARD,
            'command' => ['cat', '{project}/coverage.json'],
        ];

        $manifest = PluginManifest::fromJson(self::manifestWith($declared, [
            'permissions' => ['dashboard.show', 'project.read'],
            'checker' => [
                'key' => 'line-counter',
                'files' => ['**/*.php'],
            ],
        ]));

        $this->assertTrue($manifest->dashboard->get()->readsProject());
    }

    /**
     * @return array<string, array{mixed, array<string, mixed>}>
     */
    public static function refusedDashboards(): array
    {
        return [
            'an unknown field' => [
                [
                    ...self::DASHBOARD,
                    'network' => true,
                ],
                [],
            ],
            'no title' => [
                [
                    ...self::DASHBOARD,
                    'title' => ' ',
                ],
                [],
            ],
            'a title that is too long' => [
                [
                    ...self::DASHBOARD,
                    'title' => str_repeat('a', 41),
                ],
                [],
            ],
            'no command' => [
                [
                    ...self::DASHBOARD,
                    'command' => [],
                ],
                [],
            ],
            'a program the journal would fill in' => [
                [
                    ...self::DASHBOARD,
                    'command' => ['{input}'],
                ],
                [],
            ],
            'the list of changes' => [
                [
                    ...self::DASHBOARD,
                    'command' => ['cat', '{changes}'],
                ],
                [],
            ],
            'every minute' => [
                [
                    ...self::DASHBOARD,
                    'everyMinutes' => 1,
                ],
                [],
            ],
            'a time as text' => [
                [
                    ...self::DASHBOARD,
                    'everyMinutes' => '60',
                ],
                [],
            ],
            'no object' => ['tools/dashboard.sh', []],
            'the project without its permission' => [
                [
                    ...self::DASHBOARD,
                    'command' => ['ls', '{project}'],
                ],
                [],
            ],
            'the project without a checker' => [
                [
                    ...self::DASHBOARD,
                    'command' => ['ls', '{project}'],
                ],
                ['permissions' => ['dashboard.show', 'project.read']],
            ],
            'the older format' => [self::DASHBOARD, ['manifestVersion' => 1]],
            'no permission' => [self::DASHBOARD, ['permissions' => ['project.read']]],
        ];
    }

    /**
     * @param  mixed  $declared
     * @param  array<string, mixed>  $fields
     */
    #[DataProvider('refusedDashboards')]
    public function test_a_dashboard_of_another_shape_is_refused(mixed $declared, array $fields): void
    {
        $this->expectException(PluginRefused::class);

        PluginManifest::fromJson(self::manifestWith($declared, $fields));
    }

    /**
     * A manifest with the dashboard, and these fields in place of its own.
     *
     * @param  mixed  $dashboard
     * @param  array<string, mixed>  $fields
     * @return string
     */
    private static function manifestWith(mixed $dashboard, array $fields = []): string
    {
        return (string) json_encode([
            'key' => 'words',
            'version' => '1.0.0',
            'manifestVersion' => 2,
            'protocolVersion' => 1,
            'permissions' => ['dashboard.show'],
            'dashboard' => $dashboard,
            ...$fields,
        ]);
    }
}
