<?php

declare(strict_types=1);

namespace Tests\Fixtures\Processes;

use App\Shell\Enums\CommandClass;
use App\Shell\Enums\CommandType;
use App\Shell\Enums\EmptySelection;
use App\Shell\Enums\FramingType;
use App\Shell\Enums\Outcome;
use App\Shell\Enums\OutputEncoding;
use App\Shell\Enums\StreamUse;
use App\Shell\Enums\SummaryRule;
use App\Shell\Enums\ToolType;
use App\Shell\Data\EmptyRunPolicy;
use App\Shell\Data\ExitBranch;
use App\Shell\Data\ExitPolicy;
use App\Shell\Data\ProgramSpellings;
use App\Shell\Data\ProposedRule;
use App\Shell\Data\RuleExample;
use App\Shell\Data\RuleScope;
use App\Processes\Declarations\VerificationContract;
use App\Processes\Data\ExecutableBinding;
use App\Shell\Data\ArgumentGrammar;
use App\Shell\Data\CommandClassSet;
use App\Shell\Data\CommandRule;
use App\Shell\Data\OutputContract;
use App\Shell\Data\ProgressPolicy;
use App\Shell\Data\ReaderReference;

/**
 * The hypothetical acme verify check as a project declaration with its proven exits.
 */
final class AcmeDeclarations
{
    public static function verify(): CommandRule
    {
        $rule = CommandRule::forCheck(
            'project.acme.verify',
            new ProgramSpellings('acme', ['acme-cli']),
            ['verify'],
            ArgumentGrammar::none(),
            CommandClassSet::of(CommandClass::Read),
            CommandType::Verification,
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

        return CommandRule::from([...$rule->toArray(), 'contracts' => [$contract->toArray()]]);
    }

    public static function proposedVerify(): ProposedRule
    {
        return self::proposed(self::verify());
    }

    public static function proposed(CommandRule $rule): ProposedRule
    {
        return new ProposedRule($rule, 'acme --help documents verify as read-only', [
            RuleExample::positive('acme verify', CommandClassSet::of(CommandClass::Read)),
            RuleExample::negative('acme verify --fix'),
        ]);
    }
}
