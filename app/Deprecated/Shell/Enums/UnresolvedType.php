<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

/**
 * Why the classifier could not place segment of a command; any such fact keeps the whole command unknown.
 *
 * @deprecated
 */
enum UnresolvedType: string
{
    case UnknownProgram = 'unknown_program';
    case UnknownOption = 'unknown_option';
    case UnknownSubcommand = 'unknown_subcommand';
    case DynamicWord = 'dynamic_word';
    case UnresolvedExecutable = 'unresolved_executable';
    case InterpretedSource = 'interpreted_source';
    case UnsupportedSyntax = 'unsupported_syntax';
    case UnknownWrapperOption = 'unknown_wrapper_option';
    case PendingReview = 'pending_review';

    /**
     * Whether a segment held back for this reason may still run as an unknown command, to be classified afterwards: only
     * a word known at run time and syntax the parser cannot plan keep the journal from knowing what would run.
     */
    public function isRunnable(): bool
    {
        return match ($this) {
            self::DynamicWord, self::UnsupportedSyntax => false,
            self::UnknownProgram, self::UnknownOption, self::UnknownSubcommand, self::UnresolvedExecutable,
            self::InterpretedSource, self::UnknownWrapperOption, self::PendingReview => true,
        };
    }
}
