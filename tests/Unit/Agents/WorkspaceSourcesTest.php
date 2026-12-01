<?php

declare(strict_types=1);

namespace Tests\Unit\Agents;

use App\Files\ManifestMount;
use App\Files\Values\RelativeWorkspacePath;
use App\Hosts\ArrangementSetting;
use App\Hosts\Exceptions\WorkspaceSourceMissing;
use App\Hosts\Exceptions\WorkspaceSourcesInvalid;
use App\Hosts\ImportVolumeWorkspace;
use App\Hosts\Protocol\HostMountType;
use App\Hosts\WorkspaceSources;
use App\Models\Projects\ProjectImport;
use App\Support\HelperMounts;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Agents\TestWorkspaces;
use Tests\TestCase;

final class WorkspaceSourcesTest extends TestCase
{
    private const string SOURCES = '{"main":{"git":"git@github.com:acme/shop.git","revision":"main",'
        .'"deploy_key_secret":"deploy_key_main"},"staging":{"folder":"staging"}}';

    public function test_a_contained_start_with_a_git_source_mounts_its_environments_volume(): void
    {
        $rules = ArrangementSetting::fromConfig('contained', 'acme', self::SOURCES)
            ->mountRules(null, TestWorkspaces::installation(), []);

        $this->assertEquals(
            ManifestMount::volume('acme-workspace-main', '/workspace', true),
            $rules->workspaceMount('/ignored', TestWorkspaces::direct()),
        );
        $this->assertFalse($rules->workspaceMount('/ignored', TestWorkspaces::direct(false))->isWritable);
    }

    public function test_a_contained_start_with_a_folder_source_binds_its_server_folder(): void
    {
        $mount = ArrangementSetting::fromConfig('contained', 'acme', '{"main":{"folder":"staging"}}')
            ->mountRules(null, TestWorkspaces::installation(), [])
            ->workspaceMount('/ignored', TestWorkspaces::direct());

        $this->assertSame(HostMountType::DaemonBind, $mount->type);
        $this->assertSame('/srv/journal/workspaces/staging', $mount->source);
        $this->assertSame('/workspace', $mount->target);
    }

    public function test_a_contained_start_for_an_environment_without_a_source_is_refused_by_name(): void
    {
        $setting = ArrangementSetting::fromConfig('contained', 'acme', '{"staging":{"folder":"staging"}}');

        $this->expectException(WorkspaceSourceMissing::class);
        $this->expectExceptionMessage(WorkspaceSourceMissing::for(ArrangementSetting::ENVIRONMENT)->getMessage());

        $setting->mountRules(null, TestWorkspaces::installation(), []);
    }

    public function test_the_local_arrangement_ignores_the_sources_and_binds_the_starts_own_folder(): void
    {
        $rules = ArrangementSetting::fromConfig('local', '', '{}')->mountRules(null, TestWorkspaces::installation(), []);

        $this->assertEquals(HelperMounts::local(), $rules);
        $this->assertEquals(
            ManifestMount::bind('/Users/me/work/shop', '/workspace', true),
            $rules->workspaceMount('/Users/me/work/shop', TestWorkspaces::direct()),
        );
    }

    public function test_each_source_mounts_a_folder_inside_it_at_the_workspace(): void
    {
        $worktree = RelativeWorkspacePath::agentWorktree('01JENV', '01JAGENT');
        $sources = WorkspaceSources::fromJson(self::SOURCES, 'acme');

        $this->assertEquals(
            [
                ManifestMount::volumeFolder('acme-workspace-main', $worktree, '/workspace', true),
                ManifestMount::daemonBind(
                    '/srv/journal/workspaces/staging/.journal/worktrees/01JENV/01JAGENT',
                    '/workspace',
                    false,
                ),
            ],
            [
                $sources->for('main')->mountAt($worktree, true),
                $sources->for('staging')->mountAt($worktree, false),
            ],
        );
        $this->assertSame(
            '.journal/worktrees/01JENV/01JAGENT',
            $sources->for('main')->mountAt($worktree, true)->protocolData()->subpath,
        );
    }

    public function test_an_imported_project_mounts_its_published_folder_and_its_worktrees_inside_it(): void
    {
        $import = new ProjectImport()->forceFill(['volume' => 'acme-project-01jimport']);
        $source = ImportVolumeWorkspace::of($import);
        $worktree = RelativeWorkspacePath::agentWorktree('01JENV', '01JAGENT');

        $this->assertSame(
            ['project', 'project/.journal/worktrees/01JENV/01JAGENT', 'acme-project-01jimport', true],
            [
                $source->mount(true)->protocolData()->subpath,
                $source->mountAt($worktree, true)->protocolData()->subpath,
                $source->mount(false)->source,
                $source->offersWorktree(),
            ],
        );
    }

    public function test_the_installations_source_is_its_main_environments_and_a_git_source_or_a_cloned_folder_offers_a_worktree(): void
    {
        $git = ArrangementSetting::fromConfig('contained', 'acme', self::SOURCES);
        $folder = ArrangementSetting::fromConfig('contained', 'acme', '{"main":{"folder":"main"}}');
        $clone = ArrangementSetting::fromConfig('contained', 'acme', '{"main":{"folder":"main","git_repository":true}}');

        $this->assertEquals(
            [ManifestMount::volume('acme-workspace-main', '/workspace', true), true, false, true],
            [
                $git->installationSource()->mount(true),
                $git->offersInstallationWorktree(),
                $folder->offersInstallationWorktree(),
                $clone->offersInstallationWorktree(),
            ],
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidSources(): iterable
    {
        yield 'not json' => ['{main', 'not a JSON object'];

        yield 'a list' => ['[{"folder":"main"}]', 'not a JSON object'];

        yield 'both kinds' => ['{"main":{"git":"x","revision":"main","deploy_key_secret":"k","folder":"main"}}', 'both'];

        yield 'git without its key' => ['{"main":{"git":"x","revision":"main"}}', 'neither a folder'];
    }

    #[DataProvider('invalidSources')]
    public function test_malformed_sources_stop_the_journal_booting_with_a_named_cause(string $json, string $cause): void
    {
        $this->expectException(WorkspaceSourcesInvalid::class);
        $this->expectExceptionMessage($cause);

        ArrangementSetting::fromConfig('contained', 'acme', $json);
    }
}
