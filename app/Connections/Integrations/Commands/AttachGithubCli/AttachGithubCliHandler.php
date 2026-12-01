<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\AttachGithubCli;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Exceptions\GithubCliRefused;
use App\Connections\Integrations\ConnectPolicies;
use App\Connections\Integrations\Enums\CredentialSource;
use App\Connections\Integrations\GrantBundle;
use App\Connections\Integrations\IntegrationApprovals;
use App\Connections\Integrations\IntegrationIdentity;
use App\Connections\Integrations\IntegrationRegistry;
use App\Connections\Integrations\IntegrationSecrets;
use App\Hosts\Enums\HostInstructionStatus;
use App\Hosts\Protocol\Payloads\HostLimitedResultsPayload;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Models\Hosts\HostInstruction;
use Illuminate\Support\Str;

/**
 * Reads the token the machine's gh printed, checks it with GitHub's own account address, and connects that account under an application of the GitHub CLI: a token that never expires and that the
 * journal never revokes, as it is the owner's own gh sign-in.
 */
final readonly class AttachGithubCliHandler implements CommandHandler
{
    private const string PROVIDER = 'github';

    // gh's client, as an authorization of the CLI names it: the journal registered no OAuth app for it.
    private const string CLIENT = 'github-cli';

    private const int NOT_INSTALLED = 127;

    public function __construct(
        private ConnectPolicies $policies,
        private IntegrationApprovals $approvals,
        private IntegrationIdentity $identity,
        private IntegrationRegistry $registry,
        private IntegrationSecrets $secrets,
    ) {}

    /**
     * @throws GithubCliRefused
     */
    public function handle(AttachGithubCliCommand $command): string
    {
        $owner = $command->dispatchedBy();
        $token = $this->tokenOf(HostInstruction::findLocked($command->instructionId));
        $definition = $this->registry->get(self::PROVIDER)->definition;
        $policy = $this->policies->policyFor(self::PROVIDER, $definition->addresses->defaultBase, '', '');
        $approved = $this->approvals->approve($policy);
        $application = IntegrationApplication::create($owner, $policy, '', $approved, CredentialSource::GithubCli);
        $application->recordApproval($approved);
        $identity = $this->identity->read($policy, $definition, $token);

        $authorization = ExternalAuthorization::create(
            $owner,
            $application->issuer,
            self::CLIENT,
            $identity['subject'],
            $identity['tenant'],
        );

        $secretRef = 'grant-'.strtolower((string) Str::ulid());
        $account = IntegrationAccount::create($owner, $application, $authorization, $identity['label'], [], $secretRef);
        $this->secrets->stage($secretRef, $application->id, $account->generation, GrantBundle::ofToken($token));

        return $account->id;
    }

    /**
     * The one line gh printed; ForgetGithubCliAnswerCommand lets the run's answer go of it afterwards.
     *
     * @throws GithubCliRefused
     */
    private function tokenOf(HostInstruction $instruction): string
    {
        if ($instruction->status !== HostInstructionStatus::Done) {
            throw GithubCliRefused::notAnswered();
        }

        $result = HostLimitedResultsPayload::from($instruction->answerFacts())->results[0] ?? null;

        if ($result === null) {
            throw GithubCliRefused::unreadable();
        }

        if ($result->exitCode === self::NOT_INSTALLED) {
            throw GithubCliRefused::notInstalled();
        }

        $token = trim((string) $result->output);

        if ($result->exitCode !== 0 || $token === '') {
            throw GithubCliRefused::notSignedIn();
        }

        if (preg_match('/\s/', $token) === 1) {
            throw GithubCliRefused::unreadable();
        }

        return $token;
    }
}
