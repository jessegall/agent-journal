<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why a folder or file of a project is not given: what the program that reads it says (rust/files), or why no program can.
 */
#[TypeScript]
enum ProjectReadRefusal: string
{
    use ComparesSelf;

    case Malformed = 'malformed';
    case PrivateFile = 'private';
    case Link = 'link';
    case Missing = 'missing';
    case TooLarge = 'too_large';
    case Binary = 'binary';
    case Unreadable = 'unreadable';
    case Preparing = 'preparing';
    case NotConnected = 'not_connected';
    case WithoutFiles = 'without_files';
    case CopyAway = 'copy_away';
    case CopyGone = 'copy_gone';
    case ProgramUnavailable = 'program_unavailable';
    case ServiceUnreachable = 'service_unreachable';
    case NotAble = 'not_able';
}
