<?php

declare(strict_types=1);

namespace Tests\Fixtures\Processes;

use App\Processes\Data\ExecutableBinding;
use App\Processes\Declarations\Data\VerificationContract;
use App\Shell\Data\ArgumentGrammar;
use App\Shell\Data\EmptyRunPolicy;
use App\Shell\Data\ExitBranch;
use App\Shell\Data\ExitPolicy;
use App\Shell\Data\OutputContract;
use App\Shell\Data\ProgramSpelling;
use App\Shell\Data\ProgressPolicy;
use App\Shell\Dtos\ProposedRule;
use App\Shell\Data\ReaderReference;
use App\Shell\Data\RuleExample;
use App\Shell\Data\RuleScope;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellRule;
use App\Shell\Enums\EmptySelection;
use App\Shell\Enums\FramingType;
use App\Shell\Enums\Outcome;
use App\Shell\Enums\OutputEncoding;
use App\Shell\Enums\ShellClass;
use App\Shell\Enums\ShellType;
use App\Shell\Enums\StreamUse;
use App\Shell\Enums\SummaryRule;
use App\Shell\Enums\ToolType;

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
