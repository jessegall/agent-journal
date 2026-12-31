<?php

declare(strict_types=1);

namespace Domain\Plugins\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Throwable;

/**
 * Thrown when a change to a plugin, its releases or its projects is refused.
 */
final class PluginRefused extends DomainRefusal
{
    /**
     * The part of the package or the release the refusal is about, such as a path or a version, as plain text; none when
     * it is about the whole change.
     *
     * @var Option<string>
     */
    public private(set) Option $subject {
        get => $this->subject ??= new None();
    }

    /**
     * The refusal for anyone but an owner of the journal, who alone approves a release or switches a plugin on.
     */
    public static function notOwner(): self
    {
        return new self('plugin.not_owner', __('plugins.refused.not_owner'));
    }

    /**
     * The refusal to scan with a release that brings no image to scan with, naming the page where it is updated.
     */
    public static function needsUpdate(string $version, string $url): self
    {
        return self::about($version, 'plugin.needs_update', __('plugins.refused.needs_update', ['url' => $url]));
    }

    /**
     * The refusal for an approval of another copy than the one reviewed.
     */
    public static function digestChanged(string $version): self
    {
        return self::about(
            $version,
            'plugin.digest_changed',
            __('plugins.refused.digest_changed', ['version' => $version]),
        );
    }

    /**
     * The refusal for switching on a release the owner did not approve.
     */
    public static function notApproved(string $version): self
    {
        return self::about(
            $version,
            'plugin.not_approved',
            __('plugins.refused.not_approved', ['version' => $version]),
        );
    }

    /**
     * The refusal for a button that is no longer on the dashboard, or whose tool the plugin no longer has.
     */
    public static function buttonGone(): self
    {
        return self::about('button', 'plugin.button_gone', __('plugins.refused.button_gone'));
    }

    /**
     * The refusal to press a button while the tool of another one runs.
     */
    public static function buttonBusy(): self
    {
        return self::about('button', 'plugin.button_busy', __('plugins.refused.button_busy'));
    }

    /**
     * The refusal for a checkout that is not one of the project's.
     */
    public static function checkoutElsewhere(): self
    {
        return new self('plugin.checkout_elsewhere', __('plugins.refused.checkout_elsewhere'));
    }

    /**
     * The refusal for a switch made on an older view of the project's grant.
     */
    public static function grantMoved(int $revision): self
    {
        return new self('plugin.grant_moved', __('plugins.refused.grant_moved', ['revision' => $revision]));
    }

    /**
     * The refusal for running again a check run that has not ended.
     */
    public static function runNotEnded(): self
    {
        return new self('plugin.run_not_ended', __('plugins.refused.run_not_ended'));
    }

    /**
     * The refusal for a package the journal does not ship.
     */
    public static function unknownPackage(string $key): self
    {
        return self::about($key, 'plugin.unknown_package', __('plugins.refused.unknown_package', ['key' => $key]));
    }

    /**
     * The refusal for a manifest naming a path outside its folder.
     */
    public static function unsafePath(string $path): self
    {
        return self::about($path, 'plugin.unsafe_path', __('plugins.refused.unsafe_path', ['path' => $path]));
    }

    /**
     * The refusal for a manifest naming one file twice, also when only the case differs.
     */
    public static function duplicateFile(string $path): self
    {
        return self::about($path, 'plugin.duplicate_file', __('plugins.refused.duplicate_file', ['path' => $path]));
    }

    /**
     * The refusal for a manifest naming a file the package does not hold.
     */
    public static function missingFile(string $path): self
    {
        return self::about($path, 'plugin.missing_file', __('plugins.refused.missing_file', ['path' => $path]));
    }

    /**
     * The refusal for a permission the journal does not know.
     */
    public static function unknownPermission(string $permission): self
    {
        return self::about(
            $permission,
            'plugin.unknown_permission',
            __('plugins.refused.unknown_permission', ['permission' => $permission]),
        );
    }

    /**
     * The refusal for approving a release a second time.
     */
    public static function alreadyApproved(string $version): self
    {
        return self::about(
            $version,
            'plugin.already_approved',
            __('plugins.refused.already_approved', ['version' => $version]),
        );
    }

    /**
     * The refusal for a manifest field the journal does not know.
     */
    public static function unknownField(string $field): self
    {
        return self::about($field, 'plugin.unknown_field', __('plugins.refused.unknown_field', ['field' => $field]));
    }

    /**
     * The refusal for a manifest without a key of the right shape or a version.
     */
    public static function invalidManifest(): self
    {
        return new self('plugin.invalid_manifest', __('plugins.refused.invalid_manifest'));
    }

    /**
     * The refusal for a package with too many files or bytes.
     */
    public static function tooLarge(): self
    {
        return new self('plugin.too_large', __('plugins.refused.too_large'));
    }

    /**
     * The refusal for a file of a package that is a link, a folder or a special file.
     */
    public static function notPlainFile(string $path): self
    {
        return self::about($path, 'plugin.not_plain_file', __('plugins.refused.not_plain_file', ['path' => $path]));
    }

    /**
     * The refusal for an import folder that is not one of the imports folder.
     */
    public static function folderRefused(string $name): self
    {
        return self::about($name, 'plugin.folder_refused', __('plugins.refused.folder_refused', ['name' => $name]));
    }

    /**
     * The refusal for a Git source without the exact commit the owner approved.
     */
    public static function commitMissing(): self
    {
        return new self('plugin.commit_missing', __('plugins.refused.commit_missing'));
    }

    /**
     * The refusal for an address that is not plain https, or that carries a login.
     *
     * @param  Option<Throwable>|Throwable  $cause
     * @return self
     */
    public static function notHttps(Option|Throwable $cause = new None()): self
    {
        return new self('plugin.not_https', __('plugins.refused.not_https'), previous: $cause);
    }

    /**
     * The refusal for a tag or branch that points at another commit than the one approved.
     */
    public static function revisionMoved(): self
    {
        return new self('plugin.revision_moved', __('plugins.refused.revision_moved'));
    }

    /**
     * The refusal for a source that could not be reached.
     *
     * @param  Option<Throwable>|Throwable  $cause
     * @return self
     */
    public static function unreachable(Option|Throwable $cause = new None()): self
    {
        return new self('plugin.unreachable', __('plugins.refused.unreachable'), previous: $cause);
    }

    /**
     * The refusal for a list of plugins that answered with a redirect.
     */
    public static function redirected(): self
    {
        return new self('plugin.redirected', __('plugins.refused.redirected'));
    }

    /**
     * The refusal for a list of plugins that is not of the known shape.
     */
    public static function invalidList(): self
    {
        return new self('plugin.invalid_list', __('plugins.refused.invalid_list'));
    }

    /**
     * The refusal for a setting a manifest declares of an unknown type, or with a default that does not fit it.
     */
    public static function invalidSetting(string $key): self
    {
        return self::about($key, 'plugin.invalid_setting', __('plugins.refused.invalid_setting', ['key' => $key]));
    }

    /**
     * The refusal for a check a manifest declares without an id or with a file pattern that leads outside.
     */
    public static function invalidCheck(): self
    {
        return new self('plugin.invalid_check', __('plugins.refused.invalid_check'));
    }

    /**
     * The refusal for a checker a manifest declares without a key or files, or with a path that leads outside.
     */
    public static function invalidChecker(): self
    {
        return new self('plugin.invalid_checker', __('plugins.refused.invalid_checker'));
    }

    /**
     * For a checker with a program of its own whose image has no digest or whose command cannot be read, or that lacks the
     * permission.
     */
    public static function invalidImage(): self
    {
        return new self('plugin.invalid_image', __('plugins.refused.invalid_image'));
    }

    /**
     * For a tool the manifest declares in a way the journal does not know, or may not declare.
     */
    public static function invalidTool(string $id): self
    {
        return self::about($id, 'plugin.invalid_tool', __('plugins.refused.invalid_tool', ['id' => $id]));
    }

    /**
     * For a tool that reads named files in a plugin that brings its own image, which gets no such files.
     */
    public static function filesNeedOurImage(string $id): self
    {
        $message = __('plugins.refused.files_need_our_image', ['id' => $id]);

        return self::about($id, 'plugin.files_need_our_image', $message);
    }

    /**
     * For a dashboard the manifest declares in a way the journal does not know, or may not declare.
     */
    public static function invalidDashboard(): self
    {
        return new self('plugin.invalid_dashboard', __('plugins.refused.invalid_dashboard'));
    }

    /**
     * For a file an agent named that no tool of a plugin gets.
     */
    public static function namedFile(string $path): self
    {
        return self::about($path, 'plugin.named_file', __('plugins.refused.named_file', ['path' => $path]));
    }

    /**
     * For more files than a tool of a plugin gets.
     */
    public static function tooManyNamedFiles(int $limit): self
    {
        return new self('plugin.named_files_limit', __('plugins.refused.named_files_limit', ['limit' => $limit]));
    }

    /**
     * For a tool that reads files of a project the plugin has no copy of.
     */
    public static function nothingChecked(): self
    {
        return new self('plugin.nothing_checked', __('plugins.refused.nothing_checked'));
    }

    /**
     * For a tool whose files or fields do not fit in its container.
     */
    public static function toolTooLarge(): self
    {
        return new self('plugin.tool_too_large', __('plugins.refused.tool_too_large'));
    }

    /**
     * For a manifest in a format that came after this journal.
     */
    public static function newerManifest(): self
    {
        return new self('plugin.newer_manifest', __('plugins.refused.newer_manifest'));
    }

    /**
     * The refusal for an actor who is neither an owner of the journal nor an allowed owner of the project.
     */
    public static function notManager(): self
    {
        return new self('plugin.not_manager', __('plugins.refused.not_manager'));
    }

    /**
     * The refusal for an update by a project's owner that asks for more access than the project holds.
     */
    public static function grantExpanded(): self
    {
        return new self('plugin.grant_expanded', __('plugins.refused.grant_expanded'));
    }

    /**
     * The refusal for a release the project's settings do not fit, or whose checks the journal cannot run.
     *
     * @param  list<string>  $keys  the settings that do not fit
     * @return self
     */
    public static function incompatible(array $keys): self
    {
        return new self('plugin.incompatible', trans_choice('plugins.refused.incompatible', count($keys), [
            'keys' => implode(', ', $keys),
        ]));
    }

    /**
     * The refusal for moving a project back to an older release than it uses.
     */
    public static function older(string $version, string $current): self
    {
        $values = [
            'version' => $version,
            'current' => $current,
        ];

        return self::about($version, 'plugin.older_release', __('plugins.refused.older_release', $values));
    }

    /**
     * The refusal for an update to the release the project uses already.
     */
    public static function sameRelease(string $version): self
    {
        return self::about(
            $version,
            'plugin.same_release',
            __('plugins.refused.same_release', ['version' => $version]),
        );
    }

    /**
     * The refusal for restoring a project that used no other release before.
     */
    public static function nothingToRestore(): self
    {
        return new self('plugin.nothing_to_restore', __('plugins.refused.nothing_to_restore'));
    }

    /**
     * The refusal for a file pattern that leads outside the project, or too many of them.
     */
    public static function invalidPaths(): self
    {
        return new self('plugin.invalid_paths', __('plugins.refused.invalid_paths'));
    }

    /**
     * The refusal for giving findings to an agent when none are left to give.
     */
    public static function noFindings(): self
    {
        return new self('plugin.no_findings', __('plugins.refused.no_findings'));
    }

    /**
     * The refusal for a task of its own for each of more files than the limit.
     */
    public static function tooManyTasks(int $limit): self
    {
        return new self('plugin.too_many_tasks', __('plugins.refused.too_many_tasks', ['limit' => $limit]));
    }

    /**
     * The refusal for giving findings to an agent while the journal has no tasks.
     */
    public static function tasksOff(): self
    {
        return new self('plugin.tasks_off', __('plugins.refused.tasks_off'));
    }

    /**
     * That the chosen account, model or effort is none an agent of the owner can review with.
     */
    public static function unknownReviewer(): self
    {
        return new self('plugin.unknown_reviewer', __('plugins.refused.unknown_reviewer'));
    }

    /**
     * That the check has no report an agent can review.
     */
    public static function nothingToReview(): self
    {
        return new self('plugin.nothing_to_review', __('plugins.refused.nothing_to_review'));
    }

    /**
     * That an agent reviews the check already.
     */
    public static function reviewGoesOn(): self
    {
        return new self('plugin.review_goes_on', __('plugins.refused.review_goes_on'));
    }

    /**
     * That no owner approves reviews for the project now, on an account the actor may use.
     */
    public static function reviewNotApproved(): self
    {
        return new self('plugin.review_not_approved', __('plugins.refused.review_not_approved'));
    }

    /**
     * That the review has its result already.
     */
    public static function reviewGiven(): self
    {
        return new self('plugin.review_given', __('plugins.refused.review_given'));
    }

    /**
     * That the time of the review is over.
     */
    public static function reviewLate(): self
    {
        return new self('plugin.review_late', __('plugins.refused.review_late'));
    }

    /**
     * That the review was stopped, or is no longer approved.
     */
    public static function reviewCancelled(): self
    {
        return new self('plugin.review_cancelled', __('plugins.refused.review_cancelled'));
    }

    /**
     * That the plugin file has a profile of a shape the journal does not take.
     */
    public static function invalidProfile(string $key): self
    {
        return new self('plugin.invalid_profile', __('plugins.refused.invalid_profile', ['key' => $key]));
    }

    /**
     * That the tool reads the agent's copy, which is not on the server.
     */
    public static function copyElsewhere(): self
    {
        return new self('plugin.copy_elsewhere', __('plugins.refused.copy_elsewhere'));
    }

    /**
     * The refusal with what it is about.
     */
    private static function about(string $subject, string $refusal, string $message): self
    {
        $refused = new self($refusal, $message);

        $refused->subject = new Some($subject);

        return $refused;
    }
}
