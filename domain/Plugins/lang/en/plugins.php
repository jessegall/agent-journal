<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Packages you approve to an exact release, switched on per project.',
    'domain.title' => 'Plugins',

    // ----------[ Refused ]----------

    'refused.already_approved' => 'Release :version is approved already.',
    'refused.checkout_elsewhere' => 'That checkout is not one of this project\'s.',
    'refused.commit_missing' => 'Name the exact commit to stage.',
    'refused.digest_changed' => 'Release :version is not the copy you reviewed. Review it again.',
    'refused.duplicate_file' => 'The package names :path twice.',
    'refused.folder_refused' => 'There is no folder :name in the imports folder.',
    'refused.grant_expanded' => 'This update asks for more access. An owner of the journal has to apply it.',
    'refused.grant_moved' => 'The project\'s access changed meanwhile (now :revision). Look again.',
    'refused.incompatible' => '{0} The journal cannot run these checks.|[1,*] Settings that do not fit: :keys.',
    'refused.invalid_check' => 'The manifest declares a check without an id or with a path outside the project.',
    'refused.invalid_list' => 'This list is not a list of plugins.',
    'refused.invalid_manifest' => 'The manifest needs a key and a version.',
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

    // ----------[ Mcp ]----------

    'mcp.tools.approve_release.description' => 'Approves a staged release of a plugin with the digest you reviewed. '
        .'Owners only.',
    'mcp.tools.approve_release.plugin.description' => 'The id of the plugin.',
    'mcp.tools.approve_release.release.description' => 'The id of the release.',
    'mcp.tools.approve_release.reviewed_digest.description' => 'The digest the preview of the release showed.',
    'mcp.tools.compare.description' => 'Compares a project\'s release of a plugin with another: digests, skills, '
        .'permissions, checks, paths and settings.',
    'mcp.tools.compare.missing' => 'There is no such project or release of this plugin.',
    'mcp.tools.compare.plugin.description' => 'The id of the plugin.',
    'mcp.tools.compare.project_plugin.description' => 'The id of the project\'s choice of the plugin.',
    'mcp.tools.compare.release.description' => 'The id of the release to compare with.',
    'mcp.tools.index.description' => 'Lists the plugins the journal knows, with their key and status.',
    'mcp.tools.index_sources.description' => 'Reads a list of plugins at an https address: each entry is a Git '
        .'source to stage and review. Owners only.',
    'mcp.tools.index_sources.list.description' => 'The https address of the list.',
    'mcp.tools.read_check.description' => 'Reads one check run and what it found. Owners only.',
    'mcp.tools.read_check.missing' => 'There is no such check run of this plugin.',
    'mcp.tools.read_check.plugin.description' => 'The id of the plugin.',
    'mcp.tools.read_check.run.description' => 'The id of the check run.',
    'mcp.tools.read_release.description' => 'Reads the preview of one release of a plugin: its source, digest, files, '
        .'skills and permissions. Owners only.',
    'mcp.tools.read_release.missing' => 'There is no such release of this plugin.',
    'mcp.tools.read_release.plugin.description' => 'The id of the plugin.',
    'mcp.tools.read_release.release.description' => 'The id of the release.',
    'mcp.tools.restore.description' => 'Moves one project back to the release it used before its last update. '
        .'Owners only.',
    'mcp.tools.restore.plugin.description' => 'The id of the plugin.',
    'mcp.tools.restore.project_plugin.description' => 'The id of the project\'s choice of the plugin.',
    'mcp.tools.restore.seen_revision.description' => 'The revision of the project\'s access you saw.',
    'mcp.tools.stage_release.commit.description' => 'For git: the full commit you approve.',
    'mcp.tools.stage_release.description' => 'Stages a release of a plugin from a shipped package, a folder in the '
        .'imports folder or a Git commit, and gives its preview. Nothing is switched on. Owners only.',
    'mcp.tools.stage_release.location.description' => 'The package key, the folder name, or the https repository.',
    'mcp.tools.stage_release.revision.description' => 'For git: the tag or branch that points at the commit.',
    'mcp.tools.stage_release.source.description' => 'Where the release comes from.',
    'mcp.tools.start_check.description' => 'Starts a check of a plugin on a project it is on for. Owners only.',
    'mcp.tools.start_check.plugin.description' => 'The id of the plugin.',
    'mcp.tools.start_check.project.description' => 'The id of the project the plugin is on for.',
    'mcp.tools.update.description' => 'Moves one project to a reviewed release of its plugin. Other projects keep '
        .'theirs.',
    'mcp.tools.update.plugin.description' => 'The id of the plugin.',
    'mcp.tools.update.project_plugin.description' => 'The id of the project\'s choice of the plugin.',
    'mcp.tools.update.release.description' => 'The id of the reviewed release.',
    'mcp.tools.update.reviewed_digest.description' => 'The digest the comparison showed for the release.',
    'mcp.tools.update.seen_revision.description' => 'The revision the comparison was read on.',
    'mcp.tools.update_access.description' => 'Lets the owner of a project apply updates of its plugin within its '
        .'access. Owners only.',
    'mcp.tools.update_access.managers_may_update.description' => 'Whether the owner of the project may apply updates.',
    'mcp.tools.update_access.plugin.description' => 'The id of the plugin.',
    'mcp.tools.update_access.project_plugin.description' => 'The id of the project\'s choice of the plugin.',
    'mcp.tools.update_access.seen_revision.description' => 'The revision of the project\'s access you saw.',
];
