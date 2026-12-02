<?php

declare(strict_types=1);

namespace App\CommandRules\Enums;

/**
 * The tool a verification or build declaration is for; it selects the tool's own contract.
 */
enum ToolType: string
{
    case Pest = 'pest';
    case PhpUnit = 'phpunit';
    case Phpstan = 'phpstan';
    case PintCheck = 'pint_check';
    case PintFix = 'pint_fix';
    case CommandmentsJudge = 'commandments_judge';
    case VueTsc = 'vue_tsc';
    case Tsc = 'tsc';
    case ViteBuild = 'vite_build';
    case Other = 'other';

    /**
     * Whether the tool runs tests, as a test runner does, rather than checking or formatting code.
     */
    public function runsTests(): bool
    {
        return match ($this) {
            self::Pest, self::PhpUnit => true,
            default => false,
        };
    }
}
