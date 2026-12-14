<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why the classifier cannot say what a segment does.
 */
enum UnresolvedReason: string
{
    use ComparesSelf;
    case UnknownProgram = 'unknown_program';
    case UnknownSubcommand = 'unknown_subcommand';
    case UnknownOption = 'unknown_option';
    case UnknownWrapperOption = 'unknown_wrapper_option';
    case InterpretedSource = 'interpreted_source';
    case DynamicArgument = 'dynamic_argument';
    case UnresolvedExecutable = 'unresolved_executable';
    case UnsupportedSyntax = 'unsupported_syntax';
    case UncertainOption = 'uncertain_option';

    /**
     * Whether the reason is only that the rules lack this program, subcommand or option, so a similar known
     * command may answer for it; the other reasons leave too little written out to judge by similarity.
     */
    public function isUnknownToRules(): bool
    {
        return match ($this) {
            self::UnknownProgram, self::UnknownSubcommand, self::UnknownOption => true,
            default => false,
        };
    }
}
