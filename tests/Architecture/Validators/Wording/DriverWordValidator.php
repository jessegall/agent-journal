<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Claude Code, Codex and the like are drivers, so no name or text calls one a program. Program keeps its own meaning
 * only where it is an operating-system executable: the command classifier (Processes and Shell) and its classifications
 * of unknown programs, the sharing gateways' binaries, a shell segment's program and the sign-in executable.
 */
final readonly class DriverWordValidator extends WordLineValidator
{
    /**
     * The files where program means an operating-system executable: the command classifier and its rules, the shell,
     * the sharing gateways' binaries, a shell segment's program, the sign-in executable, and the programs the host
     * protocol ships and declares the command lines of.
     */
    private const array EXECUTABLE_SENSE = [
        'app/Deprecated/Sharing/Commands/ConfigureShareGateway/ConfigureShareGatewayCommand.php',
        'app/Deprecated/Console/Commands/ConfigureShareGatewayCommand.php',
        'app/Deprecated/Console/Commands/SuperviseSharingCommand.php',
        'app/Deprecated/Bus/Contracts/CommandClassifier.php',
        'app/Deprecated/Bus/Contracts/CommandRuleProvider.php',
        'app/Deprecated/Processes/Contracts/ProgramClassifier.php',
        'app/Deprecated/Sharing/Contracts/ShareGateway.php',
        'app/Deprecated/Shell/Data/Pages/DeclarationData.php',
        'app/Deprecated/Processes/Data/ExplainedNodeData.php',
        'app/Deprecated/Shell/Data/SegmentSummaryData.php',
        'app/Deprecated/Shell/Declarations/RuleDeclarationReader.php',
        'app/Deprecated/Sharing/Enums/GatewayAddressObservation.php',
        'app/Deprecated/Sharing/Enums/GatewayOutcome.php',
        'app/Deprecated/Support/Files/Enums/RootFolderExemption.php',
        'app/Deprecated/Shell/Enums/StepType.php',
        'app/Deprecated/Shell/Enums/UnresolvedType.php',
        'app/Deprecated/Shell/Exceptions/ShellRuleConflict.php',
        'app/Deprecated/Sharing/Exceptions/GatewayOpenFailed.php',
        'app/Support/Exceptions/SignInProtocolMissing.php',
        'app/Deprecated/Sharing/Exceptions/SupervisorInsideTransaction.php',
        'app/Deprecated/Shell/Models/RuleProposal.php',
        'app/Deprecated/Shell/Resources/RuleProposalResource.php',
        'app/Deprecated/Sharing/Models/ShareGatewayEndpoint.php',
        'app/Deprecated/Sharing/Models/ShareGatewayOperation.php',
        'app/Deprecated/Processes/Grammar/Pipelines/ReadSimpleCommandPipeline.php',
        'app/Deprecated/Providers/ProcessesServiceProvider.php',
        'app/Deprecated/Access/Concerns/AdmitsShellRuns.php',
        'app/Deprecated/Mcp/Tools/ShellCommandWriteReaderTool.php',
        'app/Deprecated/Shell/Commands/WriteShellCommandReader/WriteShellCommandReaderCommand.php',
        'app/Deprecated/Shell/Commands/WriteShellCommandReader/WriteShellCommandReaderHandler.php',
        'app/Deprecated/Shell/Events/ShellCommandReaderWritten.php',
        'app/Deprecated/Shell/Contracts/ShellCommandEvent.php',
        'app/Deprecated/Shell/Exceptions/ShellCommandUnclassified.php',
        'app/Deprecated/Skills/Shipped/ShellReadersSkill.php',
        'app/Deprecated/States/CreateReaderState.php',
        'app/Deprecated/States/StartPayloads/ReaderStart.php',
        'app/Deprecated/Shell/Models/ShellCommandClassification.php',
        'app/Deprecated/Resolvers/Shell/ShellCommandClassificationResolver.php',
        'app/Resolvers/Shell/Scopes/ShellCommandClassificationResolverScopes.php',
        'app/Deprecated/Shell/ProgramNameNormalizer.php',
        'app/Deprecated/Shell/Resources/ShellCommandClassificationResource.php',
        'app/Deprecated/Shell/Enums/ShellCommandGroup.php',
        'app/Deprecated/Shell/Events/ShellCommandClassified.php',
        'app/Deprecated/Shell/Commands/ClassifyShellCommand/ClassifyShellCommandCommand.php',
        'app/Deprecated/Shell/Commands/ClassifyShellCommand/ClassifyShellCommandHandler.php',
        'app/Deprecated/Mcp/Tools/ShellCommandClassifyTool.php',
        'app/Deprecated/Mcp/Tools/ProcessStartTool.php',
        'app/Deprecated/Processes/Events/UnknownShellCommandAdmitted.php',
        'app/Deprecated/Processes/Commands/StartProcess/StartProcessCommand.php',
        'app/Deprecated/Processes/Commands/StartProcess/StartProcessHandler.php',
        'app/Deprecated/Processes/Dtos/RunAdmission.php',
        'app/Deprecated/Processes/Dtos/ShellCommand.php',
        'app/Deprecated/Processes/Models/ProcessRun.php',
        'app/Deprecated/States/StartPayloads/ClassifyStart.php',
        'app/Deprecated/States/ClassifyShellCommandState.php',
        'app/Deprecated/States/ToolWorkRootState.php',
        'database/migrations/2026_12_04_020000_create_shell_command_classifications_table.php',
        'app/Deprecated/Bus/Classification/CommandClassifier.php',
        'app/Deprecated/Shell/ShellRuleRegistry.php',
        'app/Processes/ExecutableCheck.php',
        'app/Processes/Explanations.php',
        'app/Deprecated/Sharing/Support/Gateways/GatewayEndpoint.php',
        'app/Deprecated/Sharing/Support/Gateways/Data/GatewayConfigurationPin.php',
        'app/Deprecated/Sharing/Support/Gateways/NgrokGateway.php',
        'app/Deprecated/Sharing/Support/Gateways/GatewayChildren.php',
        'app/Deprecated/Sharing/Support/Gateways/GatewayStarter.php',
        'app/Deprecated/Sharing/Support/Gateways/TunlerGateway.php',
        'app/Deprecated/Shell/PackageScriptFinder.php',
        'app/Deprecated/Processes/PlanBuilder.php',
        'app/Deprecated/Shell/ProgramClassifierRegistry.php',
        'app/Shell/ProgramNameLookup.php',
        'app/Deprecated/Shell/Rules/BuiltIn/BuildShellRuleSet.php',
        'app/Deprecated/Shell/Rules/BuiltIn/ValidateShellRuleSet.php',
        'app/Deprecated/Shell/Rules/BuiltIn/FileShellRuleSet.php',
        'app/Deprecated/Shell/Rules/BuiltIn/GitShellRuleSet.php',
        'app/Deprecated/Processes/ProgramClassifier.php',
        'app/Deprecated/Shell/Rules/BuiltIn/NetworkShellRuleSet.php',
        'app/Deprecated/Shell/Rules/BuiltIn/PackageShellRuleSet.php',
        'app/Deprecated/Shell/Rules/BuiltIn/ProcessShellRuleSet.php',
        'app/Deprecated/Shell/Rules/BuiltIn/ReadingShellRuleSet.php',
        'app/Deprecated/Shell/Rules/BuiltIn/ToolShellRuleSet.php',
        'app/Deprecated/Shell/Rules/BuiltIn/WrapperShellRuleSet.php',
        'app/Deprecated/Sharing/Support/SharingSupervisor.php',
        'app/Processes/ShellOperations.php',
        'app/Deprecated/Processes/ShellCommandParser.php',
        'app/Deprecated/Shell/Data/ArgumentGrammar.php',
        'app/Deprecated/Shell/Dtos/Classification.php',
        'app/Shell/Dtos/ShellOperation.php',
        'app/Agents/Dtos/CommandSegment.php',
        'app/Deprecated/Shell/Data/ShellPattern.php',
        'app/Deprecated/Shell/Data/ShellRule.php',
        'app/Processes/Dtos/CommandShape.php',
        'app/Deprecated/Processes/Data/ExecutableBinding.php',
        'app/Processes/Dtos/ExecutableVerdict.php',
        'app/Deprecated/Processes/Dtos/ExecutionContext.php',
        'app/Deprecated/Shell/Dtos/SegmentClassification.php',
        'app/Deprecated/Processes/Dtos/ProgramIdentity.php',
        'app/Deprecated/Shell/Data/ProgramSpelling.php',
        'app/Deprecated/Bus/Dtos/WrapperRule.php',
        'resources/js/pages/sharing/partials/GatewayConfigureForm.vue',
    ];

    /**
     * Lines elsewhere that name the command classifier's program types or a driver's executable path setting.
     */
    private const string EXECUTABLE_LINE = '/Program(Classifier|Spellings|Identity)\b'
        .'|accounts\\.(claude|codex)_program/';

    // ----------[ Rule ]----------

    public function __construct()
    {
        parent::__construct(
            self::DRIVER_WORDS,
            exemptFiles: self::EXECUTABLE_SENSE,
            exemptLine: self::EXECUTABLE_LINE,
        );
    }

    public function paths(): array
    {
        return [
            app_path(),
            ...self::domainCode(),
            resource_path('js'),
            ...self::domainFolders('resources/js'),
        ];
    }

    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Validators/Wording/WordLineValidator.php')];
    }

    public function message(): string
    {
        return 'Say driver, not program, for Claude Code, Codex and the like.';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a line calling a driver a program is found',
                        ['tests/Deprecated/Fixtures/DriverWordValidator/SaysProgram.php'],
                        [
                            'tests/Deprecated/Fixtures/DriverWordValidator/SaysProgram.php:12',
                            'tests/Deprecated/Fixtures/DriverWordValidator/SaysProgram.php:8',
                        ],
                    ),
                    new FixtureCase(
                        'driver, TERM_PROGRAM, the programs folder and ProgramClassifier pass',
                        ['tests/Deprecated/Fixtures/DriverWordValidator/SaysDriver.php'],
                        [],
                    ),
                ];
            }
        };
    }
}
