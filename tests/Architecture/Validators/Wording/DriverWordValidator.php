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
        'app/Sharing/Commands/ConfigureShareGateway/ConfigureShareGatewayCommand.php',
        'app/Console/Commands/ConfigureShareGatewayCommand.php',
        'app/Console/Commands/SuperviseSharingCommand.php',
        'app/Bus/Contracts/CommandClassifier.php',
        'app/Bus/Contracts/CommandRuleProvider.php',
        'app/Processes/Contracts/ProgramClassifier.php',
        'app/Sharing/Contracts/ShareGateway.php',
        'app/Shell/Data/Pages/DeclarationData.php',
        'app/Processes/Data/ExplainedNodeData.php',
        'app/Shell/Data/SegmentSummaryData.php',
        'app/Shell/Declarations/RuleDeclarationReader.php',
        'app/Sharing/Enums/GatewayAddressObservation.php',
        'app/Sharing/Enums/GatewayOutcome.php',
        'app/Support/Files/Enums/RootFolderExemption.php',
        'app/Shell/Enums/StepType.php',
        'app/Shell/Enums/UnresolvedType.php',
        'app/Shell/Exceptions/ShellRuleConflict.php',
        'app/Sharing/Exceptions/GatewayOpenFailed.php',
        'app/Support/Exceptions/SignInProtocolMissing.php',
        'app/Sharing/Exceptions/SupervisorInsideTransaction.php',
        'app/Shell/Models/RuleProposal.php',
        'app/Shell/Resources/RuleProposalResource.php',
        'app/Sharing/Models/ShareGatewayEndpoint.php',
        'app/Sharing/Models/ShareGatewayOperation.php',
        'app/Processes/Grammar/Pipelines/ReadSimpleCommandPipeline.php',
        'app/Providers/ProcessesServiceProvider.php',
        'app/Access/Concerns/AdmitsShellRuns.php',
        'app/Mcp/Tools/ShellCommandWriteReaderTool.php',
        'app/Shell/Commands/WriteShellCommandReader/WriteShellCommandReaderCommand.php',
        'app/Shell/Commands/WriteShellCommandReader/WriteShellCommandReaderHandler.php',
        'app/Shell/Events/ShellCommandReaderWritten.php',
        'app/Shell/Contracts/ShellCommandEvent.php',
        'app/Shell/Exceptions/ShellCommandUnclassified.php',
        'app/Skills/Shipped/ShellReadersSkill.php',
        'app/States/CreateReaderState.php',
        'app/States/StartPayloads/ReaderStart.php',
        'app/Shell/Models/ShellCommandClassification.php',
        'app/Resolvers/Shell/ShellCommandClassificationResolver.php',
        'app/Resolvers/Shell/Scopes/ShellCommandClassificationResolverScopes.php',
        'app/Shell/ProgramNameNormalizer.php',
        'app/Shell/Resources/ShellCommandClassificationResource.php',
        'app/Shell/Enums/ShellCommandGroup.php',
        'app/Shell/Events/ShellCommandClassified.php',
        'app/Shell/Commands/ClassifyShellCommand/ClassifyShellCommandCommand.php',
        'app/Shell/Commands/ClassifyShellCommand/ClassifyShellCommandHandler.php',
        'app/Mcp/Tools/ShellCommandClassifyTool.php',
        'app/Mcp/Tools/ProcessStartTool.php',
        'app/Processes/Events/UnknownShellCommandAdmitted.php',
        'app/Processes/Commands/StartProcess/StartProcessCommand.php',
        'app/Processes/Commands/StartProcess/StartProcessHandler.php',
        'app/Processes/Dtos/RunAdmission.php',
        'app/Processes/Dtos/ShellCommand.php',
        'app/Processes/Models/ProcessRun.php',
        'app/States/StartPayloads/ClassifyStart.php',
        'app/States/ClassifyShellCommandState.php',
        'app/States/ToolWorkRootState.php',
        'database/migrations/2026_12_04_020000_create_shell_command_classifications_table.php',
        'app/Bus/Classification/CommandClassifier.php',
        'app/Shell/ShellRuleRegistry.php',
        'app/Processes/ExecutableCheck.php',
        'app/Processes/Explanations.php',
        'app/Sharing/Support/Gateways/GatewayEndpoint.php',
        'app/Sharing/Support/Gateways/Data/GatewayConfigurationPin.php',
        'app/Sharing/Support/Gateways/NgrokGateway.php',
        'app/Sharing/Support/Gateways/GatewayChildren.php',
        'app/Sharing/Support/Gateways/GatewayStarter.php',
        'app/Sharing/Support/Gateways/TunlerGateway.php',
        'app/Shell/PackageScriptFinder.php',
        'app/Processes/PlanBuilder.php',
        'app/Shell/ProgramClassifierRegistry.php',
        'app/Shell/ProgramNameLookup.php',
        'app/Shell/Rules/BuiltIn/BuildShellRuleSet.php',
        'app/Shell/Rules/BuiltIn/ValidateShellRuleSet.php',
        'app/Shell/Rules/BuiltIn/FileShellRuleSet.php',
        'app/Shell/Rules/BuiltIn/GitShellRuleSet.php',
        'app/Processes/ProgramClassifier.php',
        'app/Shell/Rules/BuiltIn/NetworkShellRuleSet.php',
        'app/Shell/Rules/BuiltIn/PackageShellRuleSet.php',
        'app/Shell/Rules/BuiltIn/ProcessShellRuleSet.php',
        'app/Shell/Rules/BuiltIn/ReadingShellRuleSet.php',
        'app/Shell/Rules/BuiltIn/ToolShellRuleSet.php',
        'app/Shell/Rules/BuiltIn/WrapperShellRuleSet.php',
        'app/Sharing/Support/SharingSupervisor.php',
        'app/Processes/ShellOperations.php',
        'app/Processes/ShellCommandParser.php',
        'app/Shell/Data/ArgumentGrammar.php',
        'app/Shell/Dtos/Classification.php',
        'app/Shell/Dtos/ShellOperation.php',
        'app/Agents/Dtos/CommandSegment.php',
        'app/Shell/Data/ShellPattern.php',
        'app/Shell/Data/ShellRule.php',
        'app/Processes/Dtos/CommandShape.php',
        'app/Processes/Data/ExecutableBinding.php',
        'app/Processes/Dtos/ExecutableVerdict.php',
        'app/Processes/Dtos/ExecutionContext.php',
        'app/Shell/Dtos/SegmentClassification.php',
        'app/Processes/Dtos/ProgramIdentity.php',
        'app/Shell/Data/ProgramSpelling.php',
        'app/Bus/Dtos/WrapperRule.php',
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
