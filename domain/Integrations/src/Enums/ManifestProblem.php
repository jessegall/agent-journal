<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What is wrong with a service file, as its diagnostic names it.
 */
enum ManifestProblem: string
{
    use ComparesSelf;
    case FolderUnreadable = 'folder_unreadable';
    case NotRegularFile = 'not_regular_file';
    case FileName = 'file_name';
    case TooLarge = 'too_large';
    case TooMany = 'too_many';
    case Syntax = 'syntax';
    case EscapedName = 'escaped_name';
    case RepeatedName = 'repeated_name';
    case UnknownName = 'unknown_name';
    case MissingName = 'missing_name';
    case WrongType = 'wrong_type';
    case InvalidValue = 'invalid_value';
    case GithubSignIn = 'github_sign_in';
    case NotOfferedYet = 'not_offered_yet';
    case Unreadable = 'unreadable';

    /**
     * The problem as a person reads it.
     */
    public function label(): string
    {
        return match ($this) {
            self::FolderUnreadable => __('integrations.manifest.problems.folder_unreadable'),
            self::NotRegularFile => __('integrations.manifest.problems.not_regular_file'),
            self::FileName => __('integrations.manifest.problems.file_name'),
            self::TooLarge => __('integrations.manifest.problems.too_large'),
            self::TooMany => __('integrations.manifest.problems.too_many'),
            self::Syntax => __('integrations.manifest.problems.syntax'),
            self::EscapedName => __('integrations.manifest.problems.escaped_name'),
            self::RepeatedName => __('integrations.manifest.problems.repeated_name'),
            self::UnknownName => __('integrations.manifest.problems.unknown_name'),
            self::MissingName => __('integrations.manifest.problems.missing_name'),
            self::WrongType => __('integrations.manifest.problems.wrong_type'),
            self::InvalidValue => __('integrations.manifest.problems.invalid_value'),
            self::GithubSignIn => __('integrations.manifest.problems.github_sign_in'),
            self::NotOfferedYet => __('integrations.manifest.problems.not_offered_yet'),
            self::Unreadable => __('integrations.manifest.problems.unreadable'),
        };
    }
}
