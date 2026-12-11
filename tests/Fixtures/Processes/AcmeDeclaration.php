<?php

declare(strict_types=1);

namespace Tests\Fixtures\Processes;

use App\Deprecated\Processes\Data\ExecutableBinding;
use App\Deprecated\Processes\Declarations\Data\VerificationContract;
use App\Deprecated\Shell\Data\ArgumentGrammar;
use App\Deprecated\Shell\Data\EmptyRunPolicy;
use App\Deprecated\Shell\Data\ExitBranch;
use App\Deprecated\Shell\Data\ExitPolicy;
use App\Deprecated\Shell\Data\OutputContract;
use App\Deprecated\Shell\Data\ProgramSpelling;
use App\Deprecated\Shell\Data\ProgressPolicy;
use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\Data\ReaderReference;
use App\Deprecated\Shell\Data\RuleExample;
use App\Deprecated\Shell\Data\RuleScope;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Enums\EmptySelection;
use App\Deprecated\Shell\Enums\FramingType;
use App\Deprecated\Shell\Enums\Outcome;
use App\Deprecated\Shell\Enums\OutputEncoding;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\Enums\ShellType;
use App\Deprecated\Shell\Enums\StreamUse;
use App\Deprecated\Shell\Enums\SummaryRule;
use App\Deprecated\Shell\Enums\ToolType;

/**
 * The hypothetical acme verify check as a project declaration with its proven exits.
 */
final class AcmeDeclaration
{
    public static function verify(): ShellRule
    {
        $rule = ShellRule::forInspection(
            'project.acme.verify',
            new ProgramSpelling('acme', ['acme-cli']),
            ['verify'],
            ArgumentGrammar::none(),
            ShellClassSet::of(ShellClass::Read),
            ShellType::Verification,
            ToolType::Other,
        )->ownedBy(RuleScope::project(), 1);
        $contract = new VerificationContract(
            'acme verify',
            ToolType::Other,
            ExecutableBinding::builtin('acme', ['/opt/tools']),
            new OutputContract(
                OutputEncoding::Utf8,
                FramingType::JsonLines,
                '1',
                StreamUse::Separate,
                SummaryRule::RequiredTerminalRecord,
                EmptyRunPolicy::invalid(),
                EmptySelection::ConfigurationProblem,
            ),
            ExitPolicy::of(
                ExitBranch::of(0, Outcome::Passed, 'summary.failed == 0'),
                ExitBranch::of(1, Outcome::Results, 'summary.failed > 0'),
            ),
            ProgressPolicy::indeterminate(),
            ReaderReference::required(),
        );

        return ShellRule::from([...$rule->toArray(), 'contracts' => [$contract->toArray()]]);
    }

    public static function proposedVerify(): ProposedRule
    {
        return self::proposed(self::verify());
    }

    public static function proposed(ShellRule $rule): ProposedRule
    {
        return new ProposedRule($rule, 'acme --help documents verify as read-only', [
            RuleExample::positive('acme verify', ShellClassSet::of(ShellClass::Read)),
            RuleExample::negative('acme verify --fix'),
        ]);
    }
}
