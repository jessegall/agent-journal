<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Enums;

/**
 * Why the classifier cannot say what a segment does.
 */
enum UnresolvedReason: string
{
    case UnknownProgram = 'unknown_program';
    case UnknownSubcommand = 'unknown_subcommand';
    case UnknownOption = 'unknown_option';
    case UnknownWrapperOption = 'unknown_wrapper_option';
    case InterpretedSource = 'interpreted_source';
    case DynamicArgument = 'dynamic_argument';
    case UnresolvedExecutable = 'unresolved_executable';
    case UnsupportedSyntax = 'unsupported_syntax';
}
