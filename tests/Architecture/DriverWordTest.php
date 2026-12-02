<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\WordLines;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Claude Code, Codex and the like are drivers, so no name or text calls one a program. Program keeps its
 * own meaning only where it is an operating-system executable: the command classifier (Processes and Shell), the
 * sharing gateways' binaries, a shell part's program and the sign-in executable.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every line of the code it judges.')]
final class DriverWordTest extends TestCase
{
    private const string HOW_TO_FIX = 'Say driver, not program, for Claude Code, Codex and the like.';

    /**
     * The files where program means an operating-system executable: the command classifier and its rules, the shell, the
     * sharing gateways' binaries, a shell part's program, the sign-in executable, and the programs the host protocol
     * ships and declares the command lines of.
     */
    private const array EXECUTABLE_SENSE = [
        'app/Api/Processes/ProposalList.php',
        'app/Sharing/Commands/ConfigureShareGateway/ConfigureShareGatewayCommand.php',
        'app/Console/Commands/ConfigureShareGatewayCommand.php',
        'app/Console/Commands/SuperviseSharingCommand.php',
        'app/Bus/Contracts/CommandClassifier.php',
        'app/Bus/Contracts/CommandRuleProvider.php',
        'app/Processes/Contracts/ProgramClassifier.php',
        'app/Sharing/Contracts/ShareGateway.php',
        'app/Profiles/Data/Pages/DeclarationData.php',
        'app/Processes/Data/ExplainedNodeData.php',
        'app/Processes/Data/PartSummaryData.php',
        'app/CommandRules/Declarations/RuleDeclarations.php',
        'app/Sharing/Enums/GatewayAddressCheck.php',
        'app/Sharing/Enums/GatewayOutcome.php',
        'app/Files/Enums/PlaceExemption.php',
        'app/CommandRules/Enums/StepType.php',
        'app/CommandRules/Enums/UnresolvedType.php',
        'app/CommandRules/Exceptions/CommandRuleConflict.php',
        'app/Sharing/Exceptions/GatewayOpenFailed.php',
        'app/Support/Exceptions/SignInProtocolMissing.php',
        'app/Sharing/Exceptions/SupervisorInsideTransaction.php',
        'app/Http/Controllers/Api/ListProposalsController.php',
        'app/CommandRules/Models/RuleProposal.php',
        'app/Sharing/Models/ShareGatewayEndpoint.php',
        'app/Sharing/Models/ShareGatewayOperation.php',
        'app/Processes/Grammar/Pipelines/ReadSimpleCommandPipeline.php',
        'app/Providers/ProcessesServiceProvider.php',
        'app/Access/ShellAdmission.php',
        'app/Support/Classification/WrapperChildFacts.php',
        'app/Support/Classification/CommandClassifier.php',
        'app/CommandRules/CommandRuleRegistry.php',
        'app/Processes/ExecutableCheck.php',
        'app/Processes/Explanations.php',
        'app/Sharing/Support/Gateways/GatewayEndpoint.php',
        'app/Sharing/Support/Gateways/GatewaySettings.php',
        'app/Sharing/Support/Gateways/NgrokGateway.php',
        'app/Sharing/Support/Gateways/GatewayChildren.php',
        'app/Sharing/Support/Gateways/GatewayStarts.php',
        'app/Sharing/Support/Gateways/TunlerGateway.php',
        'app/CommandRules/PackageScripts.php',
        'app/Processes/PlanBuilder.php',
        'app/CommandRules/ProgramClassifiers.php',
        'app/CommandRules/ProgramNames.php',
        'app/Support/Rules/BuildRules.php',
        'app/Support/Rules/CheckRules.php',
        'app/Support/Rules/FileRules.php',
        'app/Support/Rules/GitRules.php',
        'app/Support/Rules/ProgramClassifier.php',
        'app/Support/Rules/NetworkRules.php',
        'app/Support/Rules/PackageRules.php',
        'app/Support/Rules/ProcessRules.php',
        'app/Support/Rules/ReadingRules.php',
        'app/Support/Rules/ToolRules.php',
        'app/Support/Rules/WrapperRules.php',
        'app/Sharing/Support/SharingSupervisor.php',
        'app/Processes/ShellOperations.php',
        'app/Processes/ShellCommandParser.php',
        'app/CommandRules/Data/ArgumentGrammar.php',
        'app/CommandRules/Data/Classification.php',
        'app/CommandRules/Data/CommandOperation.php',
        'app/Agents/Data/CommandPart.php',
        'app/CommandRules/Data/CommandPattern.php',
        'app/CommandRules/Data/CommandRule.php',
        'app/CommandRules/Data/CommandShape.php',
        'app/Processes/Data/ExecutableBinding.php',
        'app/Processes/Data/ExecutableVerdict.php',
        'app/Processes/Data/ExecutionContext.php',
        'app/CommandRules/Data/PartClassification.php',
        'app/Processes/Data/ProgramIdentity.php',
        'app/CommandRules/Data/ProgramSpellings.php',
        'app/CommandRules/Data/WrapperRule.php',
        'resources/js/sharing/pages/sharing/GatewayConfigureForm.vue',
    ];

    /**
     * Lines elsewhere that name the command classifier's program types or a driver's executable path setting.
     */
    private const string EXECUTABLE_LINE = '/Program(Classifier|Spellings|Identity)\b|accounts\\.(claude|codex)_program/';

    public function test_no_code_calls_a_driver_a_program(): void
    {
        $folders = [
            app_path(),
            ...DomainFiles::domainCode(),
            resource_path('js'),
            ...(glob(base_path('domain/*/resources/js'), GLOB_ONLYDIR) ?: []),
        ];

        $found = array_values(array_filter(
            WordLines::in(WordLines::DRIVER_WORDS, $folders),
            fn (string $line): bool => ! in_array(self::relativePath($line), self::EXECUTABLE_SENSE, true)
                && preg_match(self::EXECUTABLE_LINE, self::text($line)) !== 1,
        ));

        $this->assertNoResults($found, self::HOW_TO_FIX);
    }

    public function test_the_driver_scan_keeps_flagging_words_beside_terminal_variables(): void
    {
        $this->assertDoesNotMatchRegularExpression(WordLines::DRIVER_WORDS, 'TERM_PROGRAM|TERM_PROGRAM_VERSION');
        $this->assertMatchesRegularExpression(WordLines::DRIVER_WORDS, 'TERM_PROGRAM|driver_program');
        $this->assertMatchesRegularExpression(WordLines::DRIVER_WORDS, 'TERM_PROGRAM_DRIVER');
    }

    /**
     * The text of the line a `path:line` names.
     */
    private static function relativePath(string $line): string
    {
        return substr(explode(':', $line)[0], strlen(base_path()) + 1);
    }

    private static function text(string $line): string
    {
        [$path, $number] = explode(':', $line);

        return (file($path, FILE_IGNORE_NEW_LINES) ?: [])[(int) $number - 1] ?? '';
    }
}
