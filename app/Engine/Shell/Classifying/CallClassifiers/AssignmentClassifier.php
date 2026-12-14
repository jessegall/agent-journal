<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\CallClassifiers;

use App\Engine\Shell\Classifying\Enums\UnresolvedReason;

/**
 * Says whether a variable assignment before a command changes which program runs or how it loads, which leaves the
 * command unknown.
 */
final readonly class AssignmentClassifier
{
    /**
     * The variables that change which program runs or what it loads.
     */
    private const array CONTEXT_VARIABLES = [
        'PATH',
        'BASH_ENV',
        'ENV',
        'IFS',
        'SHELLOPTS',
        'BASHOPTS',
        'PROMPT_COMMAND',
        'LD_PRELOAD',
        'LD_LIBRARY_PATH',
        'LD_AUDIT',
        'DYLD_INSERT_LIBRARIES',
        'DYLD_LIBRARY_PATH',
        'GIT_EXEC_PATH',
        'GIT_DIR',
        'GIT_CONFIG',
        'GIT_CONFIG_GLOBAL',
        'PERL5LIB',
        'PYTHONPATH',
        'NODE_OPTIONS',
    ];

    /**
     * Why an assignment to the variable leaves its command unknown, or nothing when it is harmless.
     *
     * @param  string  $variable
     * @return list<UnresolvedReason>
     */
    public function unresolvedOf(string $variable): array
    {
        $name = rtrim($variable, '+');
        $changesProgram = in_array($name, self::CONTEXT_VARIABLES, true) || str_starts_with($name, 'BASH_FUNC_');

        if ($changesProgram) {
            return [
                UnresolvedReason::UnresolvedExecutable,
            ];
        }

        return [];
    }
}
