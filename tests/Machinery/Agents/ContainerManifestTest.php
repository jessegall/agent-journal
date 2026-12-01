<?php

declare(strict_types=1);

namespace Tests\Machinery\Agents;

use App\Agents\ContainerManifest;
use App\Agents\Drivers\Enums\StartProfileType;
use App\Agents\Enums\ExecutionModeType;
use App\Agents\Exceptions\ManifestRefused;
use App\Agents\SecurityOptions;
use App\Agents\Values\SessionWorkspace;
use App\Files\ManifestMount;
use App\Hosts\ArrangementSetting;
use App\Hosts\Exceptions\AccountFolderInvalid;
use App\Hosts\FolderWorkspace;
use App\Hosts\Protocol\Payloads\HostWorktreeViewPayload;
use App\Models\Accounts\Account;
use App\Sessions\Values\ExecutionPolicy;
use App\Sessions\Values\GrantedProject;
use App\Support\HelperMounts;
use App\Support\RecordIdentity;
use App\Values\ExecutionBudgets;
use App\Values\SelectedAccount;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Tests\Support\Agents\TestWorkspaces;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\WithActiveAccount;
use Tests\TestCase;

/**
 * A writing helper's container gets exactly the listed controls; anything more is refused by name, and a required
 * container start is admitted only on a proven host, with a verified image and room left, before anything is kept.
 */
#[TestsMachinery(ContainerManifest::class)]
final class ContainerManifestTest extends TestCase
{
    private const string PROJECT_FOLDER = '/projects/01m7y41pesrb3jvbxmhd5ssfer';

    /**
     * A plan file a contained session mounts read-only at a place of its own.
     */
    private const string POLICY_FILE = 'managed-settings.json';

    private const string POLICY_TARGET = '/etc/claude-code/managed-settings.json';

    private const string SESSION = 'session-1';

    private const string WORKSPACE = '/workspaces/helper-7';

    use RefreshHookDatabase;
    use WithActiveAccount;

    private const string GIT_SOURCE = '{"main":{"git":"git@github.com:acme/shop.git","revision":"main",'
        .'"deploy_key_secret":"deploy_key_main"}}';

    private const string IMAGE = 'registry.example/journal-helper@sha256:0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();

        $this->chooseActiveAccounts();
    }

    public function test_a_writer_start_compiles_a_manifest_with_exactly_the_listed_controls(): void
    {
        $manifest = $this->compiled(self::SESSION, HelperMounts::local(), TestWorkspaces::direct(), self::WORKSPACE, 'journal-start-1', $this->policy(), null, SecurityOptions::none());

        $sent = $manifest->protocolData()->toArray();

        $this->assertSame(
            [self::IMAGE, '10001:10001', '/', [], true, [], true, '', 'journal-start-1', 'no', ['/tmp', '/run/journal', '/home/journal', '/home/journal-tools', '/run/journal-selection']],
            [
                $sent['image'],
                $sent['user'],
                $sent['workdir'],
                $sent['entrypoint'],
                $sent['isReadOnlyRoot'],
                $sent['capabilities'],
                $sent['blocksNewPrivileges'],
                $sent['securityOptions']['seccomp'],
                $sent['network'],
                $sent['restart'],
                array_column($sent['tmpfs'], 'target'),
            ],
        );
        $this->assertEquals(
            [ManifestMount::scratch(HelperMounts::SCRATCH_FOLDER), ManifestMount::bind('/workspaces/helper-7', self::PROJECT_FOLDER, true)],
            $manifest->mounts,
        );
        $this->assertSame(2, $manifest->budgets->cpuCores);
        $this->assertFalse(
            $this->compiled(self::SESSION, HelperMounts::local(), TestWorkspaces::direct(false), self::WORKSPACE, 'journal-start-1', $this->policy(), null, SecurityOptions::none())->mounts[1]->isWritable,
        );
    }

    public function test_a_contained_read_only_helper_mounts_the_mains_workspace_read_only_its_history_and_account(): void
    {
        $setting = ArrangementSetting::fromConfig('contained', 'acme', self::GIT_SOURCE);
        $account = new SelectedAccount(
            new RecordIdentity(Account::linkType(), '01m7y41pesrb3jvbxmhd5ssfer'),
            'claude-code',
            '/accounts/01b2',
            1,
        );

        $manifest = $this->compiled('helper-1', $setting->mountRules($account, TestWorkspaces::installation(), self::claudeMounts()), TestWorkspaces::direct(false), '/ignored', 'acme-helper-1', $this->policy(), null, SecurityOptions::none());

        $this->assertEquals(
            [
                ManifestMount::scratch(HelperMounts::SCRATCH_FOLDER),
                ManifestMount::daemonBind('/srv/journal/accounts/01b2', '/home/journal/.account', true),
                ManifestMount::volume('acme-history-helper-1', '/home/journal/.account/projects', true),
                ManifestMount::planFiles('/tmp/journal-session'),
                ...self::socketMounts('helper-1'),
                ManifestMount::planFile('managed-settings.json', '/etc/claude-code/managed-settings.json'),
                ManifestMount::volume('acme-workspace-main', self::PROJECT_FOLDER, false),
            ],
            $manifest->mounts,
        );
        // An installation folder keeps no .journal folder, so no mask needs a place in it.
        $this->assertNotContains(self::PROJECT_FOLDER.'/.journal', array_map(fn ($folder) => $folder->target, $manifest->tmpfs));
    }

    public function test_a_linked_folder_worked_directly_has_its_journal_folder_masked(): void
    {
        $setting = ArrangementSetting::fromConfig('contained', 'acme', self::GIT_SOURCE);
        $account = new SelectedAccount(
            new RecordIdentity(Account::linkType(), '01m7y41pesrb3jvbxmhd5ssfer'),
            'claude-code',
            '/accounts/01b2',
            1,
        );
        $manifest = $this->compiled('helper-1', $setting->mountRules($account, TestWorkspaces::installation(), self::claudeMounts()), TestWorkspaces::linkedFolder(false), '/ignored', 'acme-helper-1', $this->policy(), null, SecurityOptions::none());

        $this->assertContains(
            ['target' => self::PROJECT_FOLDER.'/.journal', 'options' => 'ro,size=4k,mode=0555'],
            array_map(fn ($folder) => $folder->toArray(), $manifest->tmpfs),
        );
    }

    public function test_an_unassigned_contained_session_mounts_scratch_without_a_source(): void
    {
        $setting = ArrangementSetting::fromConfig('contained', 'acme', '{}');
        $rules = $setting->mountRules(null, None::create(), []);
        $manifest = $this->compiled(self::SESSION, $rules, None::create(), self::WORKSPACE, 'acme-helper-1', $this->policy(), null, SecurityOptions::none());

        $this->assertNull($rules->workspaceSource);
        $this->assertEquals(
            ManifestMount::scratch(HelperMounts::SCRATCH_FOLDER),
            $manifest->mounts[0],
        );
        $this->assertSame([], array_filter(
            array_map(fn ($folder) => $folder->target, $manifest->tmpfs),
            fn (string $target) => str_ends_with($target, '/.journal'),
        ));
    }

    public function test_a_driver_mount_over_a_project_folder_collides_and_is_refused(): void
    {
        $setting = ArrangementSetting::fromConfig('contained', 'acme', self::GIT_SOURCE);
        $colliding = [ManifestMount::planFile('settings.json', self::PROJECT_FOLDER)];

        $this->assertRefused(fn () => $this->compiled('writer-1', $setting->mountRules(null, TestWorkspaces::installation(), $colliding), TestWorkspaces::worktree(), '/ignored', 'acme-writer-1', $this->policy(), null, SecurityOptions::none()));
    }

    public function test_a_contained_worktree_writer_mounts_its_own_worktree_of_the_source_and_no_checkout_volume(): void
    {
        $setting = ArrangementSetting::fromConfig('contained', 'acme', self::GIT_SOURCE);

        $manifest = $this->compiled('writer-1', $setting->mountRules(null, TestWorkspaces::installation(), self::claudeMounts()), TestWorkspaces::worktree(), '/ignored', 'acme-writer-1', $this->policy(), null, SecurityOptions::none());
        $wire = $manifest->preparedBy([])->withPlanFilesIn('/srv/journal/sessions/writer-1/p1/files')->protocolData()->toArray();

        $this->assertSame(
            [
                'type' => 'volume',
                'target' => self::PROJECT_FOLDER,
                'isWritable' => true,
                'subpath' => '.journal/worktrees/'.TestWorkspaces::ENVIRONMENT.'/'.TestWorkspaces::AGENT,
                'source' => 'acme-workspace-main',
            ],
            $wire['mounts'][6],
        );
        $this->assertSame(
            [
                HelperMounts::SCRATCH_FOLDER,
                '/home/journal/.account/projects',
                '/tmp/journal-session',
                HelperMounts::EXECUTOR_TARGET,
                HelperMounts::BRIDGE_TARGET,
                '/etc/claude-code/managed-settings.json',
                self::PROJECT_FOLDER,
            ],
            array_map(fn (ManifestMount $mount) => $mount->target, $manifest->mounts),
        );
        $this->assertSame(
            [[['acme-history-writer-1', false]], ['/tmp', '/run/journal', '/home/journal', '/home/journal-tools', '/run/journal-selection']],
            [
                array_map(fn (array $volume) => [$volume['name'], $volume['isAlreadyMade']], $wire['volumes']),
                array_column($wire['tmpfs'], 'target'),
            ],
        );
        $this->assertEquals(
            ManifestMount::bind(
                '/workspaces/writer-1/.journal/worktrees/'.TestWorkspaces::ENVIRONMENT.'/'.TestWorkspaces::AGENT,
                '/workspace',
                true,
            ),
            HelperMounts::local()->workspaceMount('/workspaces/writer-1', TestWorkspaces::worktree()),
        );
    }

    public function test_a_contained_worktree_writer_names_the_view_of_its_checkout_and_a_reader_names_none(): void
    {
        $setting = ArrangementSetting::fromConfig('contained', 'acme', self::GIT_SOURCE);
        $rules = $setting->mountRules(null, TestWorkspaces::installation(), self::claudeMounts());
        $reservation = TestWorkspaces::ENVIRONMENT.'/'.TestWorkspaces::AGENT;

        $writer = $this->compiled('writer-1', $rules, TestWorkspaces::worktree(), '/ignored', 'acme-writer-1', $this->policy(), null, SecurityOptions::none());
        $reader = $this->compiled('reader-1', $rules, TestWorkspaces::direct(false), '/ignored', 'acme-reader-1', $this->policy(), null, SecurityOptions::none());

        $this->assertSame(
            [[[
                'volume' => 'acme-workspace-main',
                'bindRoot' => null,
                'reservation' => $reservation,
                'branch' => 'refs/heads/journal/'.$reservation,
                'checkout' => '.journal/worktrees/'.$reservation,
                'target' => self::PROJECT_FOLDER,
                'backlink' => HelperMounts::GIT_VIEWS_FOLDER.'/'.basename(self::PROJECT_FOLDER),
            ]], []],
            [
                array_map(fn (HostWorktreeViewPayload $view) => $view->toArray(), $writer->worktreeViews),
                $reader->worktreeViews,
            ],
        );
    }

    public function test_a_parent_folder_a_credential_mount_a_mutable_tag_and_the_host_network_are_refused(): void
    {
        $workspace = [ManifestMount::bind('/workspaces/helper-7', '/workspace', true)];

        $this->assertRefused(
            fn () => ContainerManifest::make(
                self::IMAGE,
                'net',
                [ManifestMount::bind('/workspaces/helper-7/..', '/workspace', true)],
                ExecutionBudgets::defaults(),
                HelperMounts::local(),
                SecurityOptions::none(),
            ),
        );
        $this->assertRefused(
            fn () => ContainerManifest::make(
                self::IMAGE,
                'net',
                [ManifestMount::bind('/Users/me/.claude', '/workspace', true)],
                ExecutionBudgets::defaults(),
                HelperMounts::local(),
                SecurityOptions::none(),
            ),
        );
        $this->assertRefused(
            fn () => ContainerManifest::make(
                self::IMAGE,
                'net',
                [...$workspace, ManifestMount::bind('/var/run/docker.sock', '/var/run/docker.sock', true)],
                ExecutionBudgets::defaults(),
                HelperMounts::local(),
                SecurityOptions::none(),
            ),
        );
        $this->assertRefused(
            fn () => ContainerManifest::make(
                'registry.example/journal-helper:latest',
                'net',
                $workspace,
                ExecutionBudgets::defaults(),
                HelperMounts::local(),
                SecurityOptions::none(),
            ),
        );
        $this->assertRefused(
            fn () => ContainerManifest::make(
                self::IMAGE,
                'host',
                $workspace,
                ExecutionBudgets::defaults(),
                HelperMounts::local(),
                SecurityOptions::none(),
            ),
        );
    }

    public function test_a_contained_manifest_takes_its_volumes_account_and_profiles_and_goes_on_the_wire(): void
    {
        $manifest = $this->contained($this->containedMounts(), SecurityOptions::make(
            '/etc/journal/profiles/seccomp.json',
            'journal-agent',
            '/etc/journal/profiles',
        ));
        $wire = $manifest->protocolData()->toArray();

        $this->assertSame(
            [
                [
                    'type' => 'volume',
                    'target' => '/workspace',
                    'isWritable' => false,
                    'subpath' => null,
                    'source' => 'acme-workspace-s1',
                ],
                [
                    'type' => 'daemon-bind',
                    'target' => '/home/journal/.account',
                    'isWritable' => true,
                    'subpath' => null,
                    'source' => '/srv/journal/accounts/a1',
                ],
                [
                    'type' => 'volume',
                    'target' => '/home/journal/.account/projects',
                    'isWritable' => true,
                    'subpath' => null,
                    'source' => 'acme-history-s1',
                ],
            ],
            $wire['mounts'],
        );
        $this->assertSame(
            ['seccomp' => '/etc/journal/profiles/seccomp.json', 'apparmor' => 'journal-agent'],
            $wire['securityOptions'],
        );
        $this->assertSame('size='.ExecutionBudgets::DEFAULT_HOME_BYTES, $wire['tmpfs'][2]['options']);
    }

    public function test_a_local_manifest_goes_on_the_wire_as_before_with_its_bind_type(): void
    {
        $manifest = $this->compiled(self::SESSION, HelperMounts::local(), TestWorkspaces::direct(), self::WORKSPACE, 'journal-start-1', $this->policy(), null, SecurityOptions::none());

        $this->assertSame(
            [
                'type' => 'bind',
                'target' => self::PROJECT_FOLDER,
                'isWritable' => true,
                'subpath' => null,
                'source' => '/workspaces/helper-7',
            ],
            $manifest->protocolData()->toArray()['mounts'][1],
        );
    }

    public function test_an_image_loaded_from_a_saved_file_is_pinned_by_its_id(): void
    {
        $id = 'sha256:'.str_repeat('a', 64);
        $manifest = ContainerManifest::make(
            $id,
            'acme-s1',
            $this->containedMounts(),
            ExecutionBudgets::defaults(),
            HelperMounts::contained('acme', '/srv/journal/accounts/a1', new FolderWorkspace('main'), self::claudeMounts()),
            SecurityOptions::none(),
        );

        $this->assertSame($id, $manifest->image);
    }

    public function test_a_contained_start_on_an_account_binds_that_accounts_folder_and_nothing_else(): void
    {
        $setting = ArrangementSetting::fromConfig('contained', 'acme', '{"main":{"folder":"main"}}');
        $accountA = new SelectedAccount(
            new RecordIdentity(Account::linkType(), '01m7y41pesrb3jvbxmhd5ssfer'),
            'claude-code',
            '/accounts/01a1',
            1,
        );
        $accountB = new SelectedAccount(
            new RecordIdentity(Account::linkType(), '01m7y41pesrb3jvbxmhd5ssfer'),
            'claude-code',
            '/accounts/01b2',
            1,
        );

        $manifestOf = fn (SelectedAccount $account) => $this->compiled(self::SESSION, $setting->mountRules($account, TestWorkspaces::installation(), self::claudeMounts()), TestWorkspaces::direct(), self::WORKSPACE, 'acme-s1', $this->policy(), null, SecurityOptions::none());

        $this->assertEquals(
            [
                ManifestMount::scratch(HelperMounts::SCRATCH_FOLDER),
                ManifestMount::daemonBind('/srv/journal/accounts/01a1', '/home/journal/.account', true),
                ManifestMount::volume('acme-history-session-1', '/home/journal/.account/projects', true),
                ManifestMount::planFiles('/tmp/journal-session'),
                ...self::socketMounts(self::SESSION),
                ManifestMount::planFile('managed-settings.json', '/etc/claude-code/managed-settings.json'),
                ManifestMount::daemonBind('/srv/journal/workspaces/main', self::PROJECT_FOLDER, true),
            ],
            $manifestOf($accountA)->mounts,
        );
        $this->assertSame('/srv/journal/accounts/01b2', $manifestOf($accountB)->mounts[1]->source);
        $this->assertRefused(fn () => ContainerManifest::make(
            self::IMAGE,
            'acme-s1',
            [ManifestMount::daemonBind('/srv/journal/accounts/01b2', '/home/journal/.account', true)],
            ExecutionBudgets::defaults(),
            $setting->mountRules($accountA, TestWorkspaces::installation(), self::claudeMounts()),
            SecurityOptions::none(),
        ));
    }

    public function test_an_account_folder_that_is_not_a_plain_id_is_refused_before_any_container(): void
    {
        $setting = ArrangementSetting::fromConfig('contained', 'acme', '{"main":{"folder":"main"}}');

        foreach (['/accounts/..', '/accounts/a1/../b2', '/accounts/A1', '/accounts/a-1'] as $directory) {
            $account = new SelectedAccount(
                new RecordIdentity(Account::linkType(), '01m7y41pesrb3jvbxmhd5ssfer'),
                'claude-code',
                $directory,
                1,
            );
            $this->assertThrows(fn () => $setting->mountRules($account, TestWorkspaces::installation(), self::claudeMounts()), AccountFolderInvalid::class);
        }

        $this->assertEquals(HelperMounts::local(), ArrangementSetting::fromConfig('local', '', '{}')->mountRules(
            new SelectedAccount(
                new RecordIdentity(Account::linkType(), '01m7y41pesrb3jvbxmhd5ssfer'),
                'claude-code',
                '/Users/me/.journal/accounts/A1',
                1,
            ),
            TestWorkspaces::installation(),
            self::claudeMounts(),
        ));
    }

    public function test_a_contained_session_gets_its_own_history_and_a_resume_the_history_it_resumes(): void
    {
        $contained = HelperMounts::contained('acme', null, new FolderWorkspace('main'), self::claudeMounts());

        $this->assertSame([], HelperMounts::local()->sessionMounts('s1', null));
        $this->assertEquals(
            [
                ManifestMount::volume('acme-history-s1', '/home/journal/.account/projects', true),
                ManifestMount::planFiles('/tmp/journal-session'),
                ...self::socketMounts('s1'),
                ManifestMount::planFile('managed-settings.json', '/etc/claude-code/managed-settings.json'),
            ],
            $contained->sessionMounts('s1', null),
        );
        $this->assertNotEquals($contained->sessionMounts('s1', null), $contained->sessionMounts('s2', null));
        $this->assertEquals(
            [
                ManifestMount::volume('acme-history-s1', '/home/journal/.account/projects', true),
                ManifestMount::planFiles('/tmp/journal-session'),
                ...self::socketMounts('s2'),
                ManifestMount::planFile('managed-settings.json', '/etc/claude-code/managed-settings.json'),
            ],
            $contained->sessionMounts('s2', 's1'),
        );
        $this->assertSame(
            [['acme-history-s1', true]],
            array_map(
                fn ($volume) => [$volume->name, $volume->isAlreadyMade],
                $contained->sessionVolumes('s2', 's1'),
            ),
        );
    }

    public function test_a_contained_manifest_asking_for_another_mount_is_refused(): void
    {
        [$workspace, $account, $history] = $this->containedMounts();

        foreach ([
            [$workspace, ManifestMount::bind('/home/server/work', '/home/journal/.account', true)],
            [$workspace, ManifestMount::volume('other-workspace-s1', '/home/journal/.account', true)],
            [$workspace, $account, $history, ManifestMount::volume('acme-x-s1', '/workspace', true)],
            [$workspace, ManifestMount::daemonBind('/srv/journal/accounts/a2', '/home/journal/.account', true)],
            [$workspace, ManifestMount::daemonBind('/srv/journal/accounts', '/home/journal/.account', true)],
            [$workspace, ManifestMount::daemonBind('/srv/journal/../etc', '/home/journal/.account', true)],
            [$workspace, ManifestMount::volume('acme-history-s1', '/etc', true)],
        ] as $mounts) {
            $this->assertRefused(fn () => $this->contained($mounts, SecurityOptions::none()));
        }

        $this->assertRefused(fn () => SecurityOptions::make('unconfined,apparmor=unconfined', '', ''));
        $this->assertRefused(fn () => SecurityOptions::make('/tmp/seccomp.json', '', '/etc/journal/profiles'));
    }

    public function test_a_protected_start_runs_its_init_as_root_with_three_capabilities_and_says_so(): void
    {
        $manifest = $this->protected([...$this->containedMounts(), ...self::socketMounts('s1')]);
        $sent = $manifest->protocolData()->toArray();

        $this->assertSame(
            ['0:0', ['SETUID', 'SETGID', 'SETPCAP'], ['/opt/journal/bin/journal-init'], true, '/run/journal-exec', ['--', 'claude']],
            [
                $sent['user'],
                $sent['capabilities'],
                $sent['entrypoint'],
                $sent['blocksNewPrivileges'],
                $sent['mounts'][3]['target'],
                $manifest->startProfile->commandOf(['claude']),
            ],
        );
    }

    /**
     * Each project a start may reach has its own folder under /projects, named by the project's folder name; no other
     * folder there, and no way out of it, is accepted.
     */
    public function test_each_granted_project_has_its_own_folder_under_projects_and_nothing_else_there_is_accepted(): void
    {
        $project = ManifestMount::volume('acme-workspace-main', '/projects/acme-shop', false);

        $manifest = $this->contained([...$this->containedMounts(), $project], SecurityOptions::none());

        $this->assertContains($project, $manifest->mounts);

        foreach (['/projects/../etc', '/projects/main/src', '/projects/Main', '/projects'] as $target) {
            $outside = ManifestMount::volume('acme-workspace-main', $target, false);
            $this->assertRefused(fn () => $this->contained([...$this->containedMounts(), $outside], SecurityOptions::none()));
        }
    }

    public function test_a_protected_start_gives_its_init_the_project_the_workspace_points_at_and_a_plain_one_does_not(): void
    {
        $protected = $this->protected([...$this->containedMounts(), ...self::socketMounts('s1')]);

        $this->assertSame(
            [['--select='.self::PROJECT_FOLDER, '--', 'claude'], ['--', 'claude'], ['claude']],
            [
                $protected->selecting(self::PROJECT_FOLDER)->commandOf(['claude']),
                $protected->commandOf(['claude']),
                $this->contained($this->containedMounts(), SecurityOptions::none())->selecting(self::PROJECT_FOLDER)->commandOf(['claude']),
            ],
        );
    }

    public function test_a_protected_start_gives_its_init_the_files_the_program_reads_and_a_plain_one_is_refused_them(): void
    {
        $protected = $this->protected([...$this->containedMounts(), ...self::socketMounts('s1')]);
        $token = '/home/journal/.account/provider-token';

        $this->assertSame(
            ['--select='.self::PROJECT_FOLDER, '--read-file='.$token, '--', 'claude'],
            $protected->selecting(self::PROJECT_FOLDER)->readingFiles([$token])->commandOf(['claude']),
        );
        $this->assertRefused(
            fn () => $this->contained($this->containedMounts(), SecurityOptions::none())->readingFiles([$token]),
        );
    }

    public function test_a_protected_start_with_no_account_is_refused(): void
    {
        $withoutAccount = array_values(array_filter(
            $this->containedMounts(),
            fn (ManifestMount $mount) => $mount->target !== '/home/journal/.account',
        ));

        $this->assertRefused(fn () => $this->protected($withoutAccount));
    }

    public function test_the_account_mount_points_are_the_folders_inside_the_account_mounted_over(): void
    {
        $this->assertSame(['projects'], $this->protected($this->containedMounts())->accountMountPoints());
    }

    public function test_the_account_scratch_points_are_the_folders_inside_the_account_held_in_memory(): void
    {
        $scratch = ManifestMount::scratch('/home/journal/.account/tmp');
        $manifest = ContainerManifest::make(
            self::IMAGE,
            'acme-s1',
            [...$this->containedMounts(), $scratch],
            ExecutionBudgets::defaults(),
            HelperMounts::contained('acme', '/srv/journal/accounts/a1', new FolderWorkspace('main'), [...self::claudeMounts(), $scratch]),
            SecurityOptions::none(),
            false,
            StartProfileType::ProtectedAccount,
        );

        $this->assertSame(
            [['projects', 'tmp'], ['tmp']],
            [$manifest->accountMountPoints(), $manifest->accountScratchPoints()],
        );
    }

    public function test_the_plan_file_mounts_bind_the_folder_their_process_files_are_written_to(): void
    {
        $setting = ArrangementSetting::fromConfig('contained', 'acme', self::GIT_SOURCE);
        $manifest = $this->compiled('s1', $setting->mountRules(null, TestWorkspaces::installation(), self::claudeMounts()), TestWorkspaces::direct(), '/ignored', 'acme-s1', $this->policy(), null, SecurityOptions::none())->withPlanFilesIn('/srv/journal/sessions/s1/p1/files');

        $this->assertSame(
            [
                '/srv/journal/sessions/s1/p1/files',
                '/srv/journal/sessions/s1/executor',
                '/srv/journal/sessions/s1/bridge',
                '/srv/journal/sessions/s1/p1/files/managed-settings.json',
                'acme-workspace-main',
            ],
            array_slice(array_column($manifest->protocolData()->toArray()['mounts'], 'source'), 2),
        );
    }

    /**
     * @param  list<ManifestMount>  $mounts
     */
    private function protected(array $mounts): ContainerManifest
    {
        return ContainerManifest::make(
            self::IMAGE,
            'acme-s1',
            $mounts,
            ExecutionBudgets::defaults(),
            HelperMounts::contained('acme', '/srv/journal/accounts/a1', new FolderWorkspace('main'), self::claudeMounts()),
            SecurityOptions::none(),
            false,
            StartProfileType::ProtectedAccount,
        );
    }

    /**
     * @return list<ManifestMount>
     */
    private function containedMounts(): array
    {
        return [
            ManifestMount::volume('acme-workspace-s1', '/workspace', false),
            ManifestMount::daemonBind('/srv/journal/accounts/a1', '/home/journal/.account', true),
            ManifestMount::volume('acme-history-s1', '/home/journal/.account/projects', true),
        ];
    }

    /**
     * The executor and bridge socket folders every contained session binds.
     *
     * @return list<ManifestMount>
     */
    private static function socketMounts(string $session): array
    {
        return [
            ManifestMount::daemonBind("/srv/journal/sessions/{$session}/executor", HelperMounts::EXECUTOR_TARGET, true),
            ManifestMount::daemonBind("/srv/journal/sessions/{$session}/bridge", HelperMounts::BRIDGE_TARGET, true),
        ];
    }

    /**
     * @param  list<ManifestMount>  $mounts
     */
    private function contained(array $mounts, SecurityOptions $securityOptions): ContainerManifest
    {
        return ContainerManifest::make(
            self::IMAGE,
            'acme-s1',
            $mounts,
            ExecutionBudgets::defaults(),
            HelperMounts::contained('acme', '/srv/journal/accounts/a1', new FolderWorkspace('main'), self::claudeMounts()),
            $securityOptions,
        );
    }

    private function assertRefused(\Closure $make): void
    {
        $this->assertThrows($make, ManifestRefused::class);
    }

    private function policy(): ExecutionPolicy
    {
        return new ExecutionPolicy(
            ExecutionModeType::RequiredContainer,
            self::IMAGE,
            ExecutionBudgets::defaults(),
            [],
        );
    }

    public function test_a_contained_codex_session_mounts_no_plan_file_of_another_driver(): void
    {
        $codex = HelperMounts::contained('acme', null, new FolderWorkspace('main'), []);

        $this->assertSame(
            [],
            array_values(array_filter(
                $codex->sessionMounts('s1', null),
                fn (ManifestMount $mount) => $mount->target === self::POLICY_TARGET,
            )),
        );
    }

    /**
     * The plan files Claude Code's setup mounts in its contained session.
     *
     * @return list<ManifestMount>
     */
    private static function claudeMounts(): array
    {
        return [ManifestMount::planFile(self::POLICY_FILE, self::POLICY_TARGET)];
    }

    /**
     * The manifest of a session whose one workspace is granted as its project, in that project's folder, selected.
     *
     * @param  Option<SessionWorkspace>  $workspace
     */
    private function compiled(
        string $sessionId,
        HelperMounts $rules,
        Option $workspace,
        string $localFolder,
        string $network,
        ExecutionPolicy $policy,
        string|null $resumedSessionId,
        SecurityOptions $security,
    ): ContainerManifest {
        $projects = $workspace->map(fn (SessionWorkspace $granted) => [new GrantedProject(
            $rules,
            $granted,
            $rules->workspaceMount($localFolder, Some::create($granted))->at(self::PROJECT_FOLDER),
        )])->getOrElse([]);

        return ContainerManifest::compile(
            $sessionId,
            self::IMAGE,
            $policy,
            $network,
            $rules,
            $resumedSessionId,
            $security,
            StartProfileType::Standard,
            [],
            $projects,
            $projects === [] ? HelperMounts::SCRATCH_FOLDER : self::PROJECT_FOLDER,
        );
    }
}
