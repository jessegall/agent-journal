<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

use App\Deprecated\Shell\Enums\ShellAccess;
/**
 * What one executable segment may do. A segment can hold several classes, and none implies
 * another: edit never implies write. An unknown segment has no class of its own; it carries an unresolved fact instead.
 *
 * @deprecated
 */
enum ShellClass: string
{
    case Read = 'read';
    case Write = 'write';
    case Edit = 'edit';
    case Delete = 'delete';
    case Network = 'network';
    case ProcessControl = 'process_control';
    case PrivilegeChange = 'privilege_change';
    case VersionControl = 'version_control';
    case PackageInstall = 'package_install';
    case Verification = 'verification';
    case Build = 'build';
    case JournalOperation = 'journal_operation';

    /**
     * The class as a user reads it; verification is shown as Tests and checks.
     */
    public function label(): string
    {
        return match ($this) {
            self::Read => 'Read',
            self::Write => 'Write',
            self::Edit => 'Edit',
            self::Delete => 'Delete',
            self::Network => 'Network',
            self::ProcessControl => 'Process control',
            self::PrivilegeChange => 'Privilege change',
            self::VersionControl => 'Version control',
            self::PackageInstall => 'Package install',
            self::Verification => 'Tests and checks',
            self::Build => 'Build',
            self::JournalOperation => 'Journal operation',
        };
    }

    /**
     * Whether the class changes files on disk.
     */
    public function isFileChange(): bool
    {
        return in_array($this, [self::Write, self::Edit, self::Delete, self::PackageInstall], true);
    }

    /**
     * The access types a policy must grant for this class, beside the Execute every run needs; a journal operation is
     * governed by its own endpoint's operation, so it adds none here.
     *
     * @return list<ShellAccess>
     */
    public function accessTypes(): array
    {
        return match ($this) {
            self::Read => [ShellAccess::Read],
            self::Write => [
                ShellAccess::Create,
                ShellAccess::Edit,
            ],
            self::Edit, self::VersionControl => [ShellAccess::Edit],
            self::Delete => [ShellAccess::Delete],
            self::Network => [ShellAccess::Network],
            self::ProcessControl => [ShellAccess::Execute],
            self::PrivilegeChange => [ShellAccess::Admin],
            self::PackageInstall => [
                ShellAccess::Create,
                ShellAccess::Network,
            ],
            self::Verification => [ShellAccess::Test],
            self::Build => [ShellAccess::Build],
            self::JournalOperation => [],
        };
    }
}
