<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Packages you approve to an exact release, switched on per project.',
    'domain.title' => 'Plugins',

    // ----------[ Checkout ]----------

    'checkout.own' => 'Checkout :checkout',
    'checkout.shared' => 'Shared checkout',

    // ----------[ Panels ]----------

    'panels.coverage.empty' => 'Every promised rule checked every file.',
    'panels.coverage.title' => 'Coverage',
    'panels.findings.empty' => 'No findings.',
    'panels.findings.title' => 'Findings',

    // ----------[ Reasons ]----------

    'reasons.changing' => 'Files changed while they were copied',
    'reasons.checker-failed' => 'Checker stopped',
    'reasons.checker-timeout' => 'Checker took too long',
    'reasons.checker-unavailable' => 'Checker could not be built',
    'reasons.enqueue-failed' => 'Could not be queued',
    'reasons.file-missing' => 'File not in the copy',
    'reasons.file-not-php' => 'Not a PHP file',
    'reasons.file-outside-project' => 'Outside the project',
    'reasons.file-unreadable' => 'File could not be read',
    'reasons.grant-changed' => 'Access changed meanwhile',
    'reasons.no-php-files' => 'No PHP files to check',
    'reasons.package-not-required' => 'Package not used',
    'reasons.parser_unavailable' => 'File could not be read',
    'reasons.reads-beyond-one-file' => 'Needs the whole project',
    'reasons.rule-failed' => 'Rule stopped',
    'reasons.too-many-files' => 'Too many files',
    'reasons.unavailable' => 'Checkout not available',
    'reasons.unreadable-report' => 'Report could not be read',
    'reasons.unsupported-source' => 'Not a Git checkout',

    // ----------[ Rules ]----------

    'rules.bounded-reads' => 'Bounded reads',
    'rules.first-or-throw' => 'First or throw',
    'rules.limit-constant-name' => 'Limit constant name',
    'rules.line-width' => 'Line width',
    'rules.mixed-condition-checks' => 'Mixed condition checks',
    'rules.model-casts-below-attributes' => 'Model casts below attributes',
    'rules.name-says-kind' => 'Name says kind',
    'rules.work-stack-decision' => 'Work stack decision',

    // ----------[ Refused ]----------

    'refused.already_approved' => 'Release :version is approved already.',
    'refused.checkout_elsewhere' => 'That checkout is not one of this project\'s.',
    'refused.commit_missing' => 'Name a tag, a branch or a commit.',
    'refused.digest_changed' => 'Release :version is not the copy you reviewed. Review it again.',
    'refused.duplicate_file' => 'The package names :path twice.',
    'refused.folder_refused' => 'There is no folder :name in the imports folder.',
    'refused.grant_expanded' => 'This update asks for more access. An owner of the journal has to apply it.',
    'refused.grant_moved' => 'The project\'s access changed meanwhile (now :revision). Look again.',
    'refused.incompatible' => '{0} The journal cannot run these checks.|[1,*] Settings that do not fit: :keys.',
    'refused.invalid_check' => 'The manifest declares a check without an id or with a path outside the project.',
    'refused.invalid_list' => 'This list is not a list of plugins.',
    'refused.invalid_manifest' => 'The manifest needs a key and a version.',
    'refused.invalid_paths' => 'Use at most 50 file patterns inside the project.',
    'refused.invalid_setting' => 'The manifest declares the setting :key in a way the journal does not know.',
    'refused.missing_file' => 'The package names :path, but holds no such file.',
    'refused.not_approved' => 'Release :version is not approved yet.',
    'refused.not_https' => 'Use a public https address without a login.',
    'refused.not_manager' => 'Only an owner of the journal, or of the project when allowed, updates its plugin.',
    'refused.not_owner' => 'Only an owner of the journal manages plugins and their checks.',
    'refused.not_plain_file' => 'The package names :path, which is a link or no plain file.',
    'refused.nothing_to_restore' => 'This project used no other release before.',
    'refused.redirected' => 'The list moved to another address. Use that address.',
    'refused.revision_moved' => 'That tag or branch points at another commit now. Review the new commit.',
    'refused.run_not_ended' => 'This check is still running; run it again once it ended.',
    'refused.same_release' => 'The project uses release :version already.',
    'refused.too_large' => 'The package has too many files or is too large.',
    'refused.unknown_field' => 'The manifest holds :field, which the journal does not know.',
    'refused.unknown_package' => 'The journal ships no plugin :key.',
    'refused.unknown_permission' => 'The package asks for :permission, which the journal does not know.',
    'refused.unreachable' => 'The source could not be reached. Try again later.',
    'refused.unsafe_path' => 'The package names :path, which leads outside its folder.',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.installed' => 'Installed',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Plugins',

    // ----------[ List ]----------

    'list.installed' => 'Installed',
    'list.needs_you' => 'Needs you',
    'list.projects' => '{1} :count project|[2,*] :count projects',
    'list.review' => 'Review',
    'list.update' => 'Update',

    // ----------[ Add ]----------

    'add.commit_form' => 'The full commit',
    'add.location_needed' => 'Needed',
    'add.revision_form' => 'A tag or branch',
    'add.revision_needed' => 'Needed',
    'add.title' => 'Add plugin',

    // ----------[ Review ]----------

    'review.title' => 'Review',

    // ----------[ Run ]----------

    'run.title' => 'Check',

    // ----------[ Sources ]----------

    'sources.folder' => 'Folder',
    'sources.git' => 'Git',
    'sources.included' => 'Included',
    'sources.list' => 'List',

    // ----------[ Runs ]----------

    'runs.after_edits' => 'After edits',
    'runs.by_hand' => 'By hand',

    // ----------[ Checkouts ]----------

    'checkouts.own' => 'Own',
    'checkouts.own_named' => 'Own · :name',
    'checkouts.shared' => 'Shared · with subagents',

    // ----------[ States ]----------

    'states.approved' => 'Approved',
    'states.cancelled' => 'Cancelled',
    'states.failed' => 'Failed',
    'states.findings' => '{0} No findings|{1} :count finding|[2,*] :count findings',
    'states.incomplete' => 'Incomplete',
    'states.no_checks' => 'No checks',
    'states.not_approved' => 'Not approved',
    'states.passed' => 'Passed',
    'states.queued' => 'Queued',
    'states.revoked' => 'Revoked',
    'states.running' => 'Running',
    'states.unavailable' => 'Unavailable',

    // ----------[ Outcomes ]----------

    'outcomes.files_missed' => '{1} :count file not checked|[2,*] :count files not checked',
    'outcomes.in_files' => '{1} In :count file|[2,*] In :count files',
    'outcomes.no_findings' => 'No findings',
    'outcomes.rules_missed' => '{1} :count rule not checked|[2,*] :count rules not checked',
    'outcomes.starts_soon' => 'Starts soon',

    // ----------[ Values ]----------

    'values.none' => 'None',
    'values.off' => 'Off',
    'values.on' => 'On',
    'values.previous' => 'Previous',

    // ----------[ Notices ]----------

    'notices.restored' => 'Restored :version',

    // ----------[ Rights ]----------

    'rights.check' => 'Run checks',
    'rights.check_line' => 'On a copy of the files',
    'rights.read' => 'Read files',
    'rights.read_line' => 'Projects it is on for',
    'rights.share' => 'Share skills',
    'rights.share_line' => 'With agents in the project',

    // ----------[ Facts ]----------

    'facts.check' => 'Check',
    'facts.checkout' => 'Checkout',
    'facts.commit' => 'Commit',
    'facts.digest' => 'Digest',
    'facts.files' => 'Files',
    'facts.release' => 'Release',
    'facts.revision' => 'Tag or branch',
    'facts.snapshot' => 'Snapshot',
    'facts.source' => 'Source',
    'facts.started_by' => 'Started by',
    'facts.started_from' => 'Started from',

    // ----------[ Refusals ]----------

    'refusals.digest_changed' => 'Changed since review',
    'refusals.duplicate_file' => 'File named twice',
    'refusals.folder_refused' => 'Folder not found',
    'refusals.grant_moved' => 'Access changed',
    'refusals.invalid_list' => 'List refused',
    'refusals.invalid_list_line' => 'Not a list of plugins',
    'refusals.invalid_setting' => 'Setting refused',
    'refusals.missing_file' => 'File missing',
    'refusals.not_https' => 'Address refused',
    'refusals.not_https_line' => 'Public https, no login',
    'refusals.not_plain_file' => 'Link instead of a file',
    'refusals.other' => 'Refused',
    'refusals.redirected' => 'Address moved',
    'refusals.revision_moved' => 'Tag or branch moved',
    'refusals.too_large' => 'Package too large',
    'refusals.unknown_field' => 'Unknown field',
    'refusals.unknown_permission' => 'Unknown permission',
    'refusals.unreachable' => 'Source not reached',
    'refusals.unsafe_path' => 'Path outside the package',

    // ----------[ Frontend ]----------

    'frontend.add_folder.folder' => 'Folder',
    'frontend.add_folder.review' => 'Review',
    'frontend.add_folder.title' => 'Folder',
    'frontend.add_folder.where' => 'In the imports folder',
    'frontend.add_git.address' => 'Address',
    'frontend.add_git.commit' => 'Commit',
    'frontend.add_git.optional' => 'Optional',
    'frontend.add_git.retry' => 'Retry',
    'frontend.add_git.review' => 'Review',
    'frontend.add_git.revision' => 'Tag or branch',
    'frontend.add_git.title' => 'Repository',
    'frontend.add_included.title' => 'Included',
    'frontend.add_list.address' => 'Address of the list',
    'frontend.add_list.read' => 'Read',
    'frontend.add_list.retry' => 'Retry',
    'frontend.add_list.title' => 'List',
    'frontend.index.add' => 'Add plugin',
    'frontend.index.last_check' => 'Last check',
    'frontend.index.none' => 'No plugins',
    'frontend.index.owner' => 'Owner: :name',
    'frontend.index.owners_only' => 'Owners only',
    'frontend.index.plugin' => 'Plugin',
    'frontend.index.projects' => 'Projects',
    'frontend.index.release' => 'Release',
    'frontend.plugin_access.checkout' => 'Checkout',
    'frontend.plugin_access.owner_may_update' => 'Project owner may update',
    'frontend.plugin_access.title' => 'Access',
    'frontend.plugin_add_frame.cancel' => 'Cancel',
    'frontend.plugin_add_frame.none' => 'None',
    'frontend.plugin_add_frame.review' => 'Review',
    'frontend.plugin_add_frame.source' => 'Source',
    'frontend.plugin_add_frame.to_review' => 'To review',
    'frontend.plugin_bar.label' => 'Plugin',
    'frontend.plugin_checked_files.all' => 'All',
    'frontend.plugin_checked_files.all_files' => 'All files',
    'frontend.plugin_checked_files.title' => 'Files to check',
    'frontend.plugin_checks.title' => 'Checks',
    'frontend.plugin_coverage.left_out' => '{1} :count rule not for this project|[2,*] :count rules not for this project',
    'frontend.plugin_coverage.title' => 'Coverage',
    'frontend.plugin_coverage_bar.rules' => ':checked of :total rules',
    'frontend.plugin_details.title' => 'Details',
    'frontend.plugin_findings.title' => 'Findings',
    'frontend.plugin_last_checks.none' => 'None',
    'frontend.plugin_last_checks.title' => 'Last checks',
    'frontend.plugin_missed.title' => 'Not checked',
    'frontend.plugin_offers.installed' => 'Installed',
    'frontend.plugin_offers.review' => 'Review',
    'frontend.plugin_path_entry.add' => 'Add',
    'frontend.plugin_path_entry.add_files' => 'Add files',
    'frontend.plugin_path_entry.cancel' => 'Cancel',
    'frontend.plugin_path_entry.pattern' => 'Files',
    'frontend.plugin_paths.remove' => 'Remove :path',
    'frontend.plugin_progress.queued' => 'Queued',
    'frontend.plugin_progress.result' => 'Result',
    'frontend.plugin_progress.running' => 'Running',
    'frontend.plugin_progress.title' => 'Progress',
    'frontend.plugin_project_release.in_use' => 'In use',
    'frontend.plugin_project_release.restore' => 'Restore',
    'frontend.plugin_project_release.title' => 'Release',
    'frontend.plugin_projects.no_checkout' => 'No checkout',
    'frontend.plugin_projects.none' => 'None',
    'frontend.plugin_projects.title' => 'Projects',
    'frontend.plugin_releases.add' => 'Add release',
    'frontend.plugin_releases.approved' => 'Approved :day',
    'frontend.plugin_releases.ask' => 'Revoke :version?',
    'frontend.plugin_releases.cancel' => 'Cancel',
    'frontend.plugin_releases.for_good' => 'For good',
    'frontend.plugin_releases.in_use' => '{1} In use · :count project|[2,*] In use · :count projects',
    'frontend.plugin_releases.not_approved' => 'Not approved',
    'frontend.plugin_releases.review' => 'Review',
    'frontend.plugin_releases.revoke' => 'Revoke',
    'frontend.plugin_releases.revoked' => 'Revoked :day',
    'frontend.plugin_releases.title' => 'Releases',
    'frontend.plugin_releases.turns_off' => '{1} Off for :count project, for good|[2,*] Off for :count projects, for good',
    'frontend.plugin_rights.title' => 'May do',
    'frontend.plugin_save_mark.saved' => 'Saved',
    'frontend.plugin_save_mark.saving' => 'Saving',
    'frontend.plugin_settings.title' => 'Settings',
    'frontend.plugin_skills.title' => 'Skills',
    'frontend.plugin_steps.label' => 'Steps',
    'frontend.plugin_steps.project' => 'Project',
    'frontend.plugin_steps.review' => 'Review',
    'frontend.plugin_steps.source' => 'Source',
    'frontend.project.after_edits' => 'After edits',
    'frontend.project.by_hand' => 'By hand',
    'frontend.project.off' => 'Off',
    'frontend.project.on' => 'On',
    'frontend.project.on_for' => 'On for :project',
    'frontend.project.run' => 'Run check',
    'frontend.project.when' => 'When checks run',
    'frontend.review.approve' => 'Approve',
    'frontend.review.cancel' => 'Cancel',
    'frontend.review.origin' => 'Source',
    'frontend.review.settings' => 'Settings',
    'frontend.run.again' => 'Run again',
    'frontend.run.cancel' => 'Cancel',
    'frontend.run.change_checkout' => 'Change checkout',
    'frontend.run.checked' => 'Checked',
    'frontend.run.checking' => 'Checking',
    'frontend.run.none' => 'None',
    'frontend.run.not_checked' => 'Not checked',
    'frontend.run.retry' => 'Retry',
    'frontend.run.time' => 'Time',
    'frontend.run.why' => 'Why',
    'frontend.show.added' => 'Added :day',
    'frontend.show.new_release' => 'New release :version',
    'frontend.show.review' => 'Review',
    'frontend.show.turn_on' => 'Turn on for a project',

    // ----------[ Mcp ]----------

    'mcp.tools.approve_release.description' => 'Approves a staged release of a plugin with the digest you reviewed. Owners only.',
    'mcp.tools.approve_release.done' => 'Approved a plugin release',
    'mcp.tools.approve_release.plugin.description' => 'The id of the plugin.',
    'mcp.tools.approve_release.release.description' => 'The id of the release.',
    'mcp.tools.approve_release.reviewed_digest.description' => 'The digest the preview of the release showed.',
    'mcp.tools.compare.description' => 'Compares a project\'s release of a plugin with another: digests, skills, permissions, checks, paths and settings.',
    'mcp.tools.compare.done' => 'Compared plugin releases',
    'mcp.tools.compare.missing' => 'There is no such project or release of this plugin.',
    'mcp.tools.compare.plugin.description' => 'The id of the plugin.',
    'mcp.tools.compare.project_plugin.description' => 'The id of the project\'s choice of the plugin.',
    'mcp.tools.compare.release.description' => 'The id of the release to compare with.',
    'mcp.tools.index.description' => 'Lists the plugins the journal knows, with their key and status.',
    'mcp.tools.index_sources.description' => 'Reads a list of plugins at an https address: each entry is a Git source to stage and review. Owners only.',
    'mcp.tools.index_sources.list.description' => 'The https address of the list.',
    'mcp.tools.read_check.description' => 'Reads one check run, which checkout it checked and what it found: owners, and the agent that started it while it still works there.',
    'mcp.tools.read_check.missing' => 'There is no such check run of this plugin.',
    'mcp.tools.read_check.plugin.description' => 'The id of the plugin.',
    'mcp.tools.read_check.run.description' => 'The id of the check run.',
    'mcp.tools.read_release.description' => 'Reads the preview of one release of a plugin: its source, digest, files, skills and permissions. Owners only.',
    'mcp.tools.read_release.missing' => 'There is no such release of this plugin.',
    'mcp.tools.read_release.plugin.description' => 'The id of the plugin.',
    'mcp.tools.read_release.release.description' => 'The id of the release.',
    'mcp.tools.restore.description' => 'Moves one project back to the release it used before its last update. Owners only.',
    'mcp.tools.restore.plugin.description' => 'The id of the plugin.',
    'mcp.tools.restore.project_plugin.description' => 'The id of the project\'s choice of the plugin.',
    'mcp.tools.restore.seen_revision.description' => 'The revision of the project\'s access you saw.',
    'mcp.tools.stage_release.commit.description' => 'For git: the full commit. Leave it out to take the one the tag or branch points at now.',
    'mcp.tools.stage_release.description' => 'Stages a release of a plugin from a shipped package, a folder in the imports folder or a Git commit, and gives its preview. Nothing is switched on. Owners only.',
    'mcp.tools.stage_release.location.description' => 'The package key, the folder name, or the https repository.',
    'mcp.tools.stage_release.revision.description' => 'For git: the tag or branch. Given with a commit, it must still point at it.',
    'mcp.tools.stage_release.source.description' => 'Where the release comes from.',
    'mcp.tools.start_check.description' => 'Starts a check of a plugin on a project it is on for. Owners only.',
    'mcp.tools.start_check.plugin.description' => 'The id of the plugin.',
    'mcp.tools.start_check.project.description' => 'The id of the project the plugin is on for.',
    'mcp.tools.update.description' => 'Moves one project to a reviewed release of its plugin. Other projects keep theirs.',
    'mcp.tools.update.plugin.description' => 'The id of the plugin.',
    'mcp.tools.update.project_plugin.description' => 'The id of the project\'s choice of the plugin.',
    'mcp.tools.update.release.description' => 'The id of the reviewed release.',
    'mcp.tools.update.reviewed_digest.description' => 'The digest the comparison showed for the release.',
    'mcp.tools.update.seen_revision.description' => 'The revision the comparison was read on.',
    'mcp.tools.update_access.description' => 'Lets the owner of a project apply updates of its plugin within its access. Owners only.',
    'mcp.tools.update_access.managers_may_update.description' => 'Whether the owner of the project may apply updates.',
    'mcp.tools.update_access.plugin.description' => 'The id of the plugin.',
    'mcp.tools.update_access.project_plugin.description' => 'The id of the project\'s choice of the plugin.',
    'mcp.tools.update_access.seen_revision.description' => 'The revision of the project\'s access you saw.',
    'mcp.tools.update_settings.check_runs.description' => 'When the checks run.',
    'mcp.tools.update_settings.description' => 'Sets a project\'s plugin settings: its values, the files its checks read and when they run.',
    'mcp.tools.update_settings.eligible_paths.description' => 'File patterns the checks are narrowed to.',
    'mcp.tools.update_settings.plugin.description' => 'The id of the plugin.',
    'mcp.tools.update_settings.project_plugin.description' => 'The id of the project\'s choice of the plugin.',
    'mcp.tools.update_settings.seen_revision.description' => 'The revision of the project\'s access you saw.',
    'mcp.tools.update_settings.settings.description' => 'The value of each setting the release declares, by its key.',
];
