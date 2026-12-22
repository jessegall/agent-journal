<?php

declare(strict_types=1);

namespace Domain\Plugins\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a plugin, its releases or its projects is refused.
 */
final class PluginRefused extends DomainRefusal
{
    /**
     * The refusal for anyone but an owner of the journal, who alone approves a release or switches a plugin on.
     */
    public static function notOwner(): self
    {
        return new self('plugin.not_owner', __('plugins.refused.not_owner'));
    }

    /**
     * The refusal for an approval of another copy than the one reviewed.
     */
    public static function digestChanged(string $version): self
    {
        return new self('plugin.digest_changed', __('plugins.refused.digest_changed', ['version' => $version]));
    }

    /**
     * The refusal for switching on a release the owner did not approve.
     */
    public static function notApproved(string $version): self
    {
        return new self('plugin.not_approved', __('plugins.refused.not_approved', ['version' => $version]));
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
        return new self('plugin.unknown_package', __('plugins.refused.unknown_package', ['key' => $key]));
    }

    /**
     * The refusal for a manifest naming a path outside its folder.
     */
    public static function unsafePath(string $path): self
    {
        return new self('plugin.unsafe_path', __('plugins.refused.unsafe_path', ['path' => $path]));
    }

    /**
     * The refusal for a manifest naming one file twice, also when only the case differs.
     */
    public static function duplicateFile(string $path): self
    {
        return new self('plugin.duplicate_file', __('plugins.refused.duplicate_file', ['path' => $path]));
    }

    /**
     * The refusal for a manifest naming a file the package does not hold.
     */
    public static function missingFile(string $path): self
    {
        return new self('plugin.missing_file', __('plugins.refused.missing_file', ['path' => $path]));
    }

    /**
     * The refusal for a permission the journal does not know.
     */
    public static function unknownPermission(string $permission): self
    {
        return new self('plugin.unknown_permission', __('plugins.refused.unknown_permission', [
            'permission' => $permission,
        ]));
    }

    /**
     * The refusal for approving a release a second time.
     */
    public static function alreadyApproved(string $version): self
    {
        return new self('plugin.already_approved', __('plugins.refused.already_approved', ['version' => $version]));
    }
}
