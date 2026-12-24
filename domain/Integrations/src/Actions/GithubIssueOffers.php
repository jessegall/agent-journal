<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Contracts\ActionOfferSource;
use Domain\Integrations\Data\ActionFieldData;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Data\IntegrationDefinitionData;
use Domain\Integrations\Data\SignInCredentialData;
use Domain\Integrations\Enums\ActionMethod;
use Domain\Integrations\Enums\ActionPosition;
use Domain\Integrations\Enums\BodyFormat;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Http\Requests\RelayGithubApiRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatGithubAccountReader;
use Override;

/**
 * Lets an agent prepare an issue on GitHub with the account a chat of it uses. The owner of the account always sees the
 * exact text first, also in a chat that allows every other action.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class GithubIssueOffers implements ActionOfferSource
{
    /**
     * The address the issues are sent to.
     */
    public const string ADDRESS = 'https://'.RelayGithubApiRequest::API_HOST;

    private const string KEY = 'create-issue';

    /**
     * The name of the login of the account among the parts of a sign-in.
     */
    private const string TOKEN = 'token';

    private const int TITLE_LIMIT = 256;

    /**
     * The most characters GitHub takes for the text of an issue.
     */
    private const int TEXT_LIMIT = 65_536;

    public function __construct(private ChatGithubAccountReader $accounts) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offersTo(string $actorId): array
    {
        return array_map(self::offerOf(...), $this->accounts->accountsFor($actorId));
    }

    /**
     * The action with the login of the account.
     */
    private static function offerOf(IntegrationAccount $account): OfferedAction
    {
        $credential = SignInCredentialData::token(self::TOKEN);
        $action = self::actionWith($credential);

        $definition = IntegrationDefinitionData::from([
            'source' => IntegrationSource::OpenApi,
            'destination' => self::ADDRESS,
            'actions' => [$action],
            'signIn' => [$credential],
        ]);

        return new OfferedAction(
            $account->id,
            $account->title(),
            $definition,
            $action,
            new Some($account->githubReference()),
            $account->secretOwner(),
            needsApproval: true,
            tokenName: new Some(self::TOKEN),
        );
    }

    /**
     * The action, which signs in with the credential.
     */
    private static function actionWith(SignInCredentialData $credential): IntegrationActionData
    {
        $name = ['type' => 'string', 'maxLength' => 100];

        return IntegrationActionData::from([
            'key' => self::KEY,
            'label' => __('integrations.github_issue.label'),
            'description' => __('integrations.prompts.github_issue.description'),
            'method' => ActionMethod::Post,
            'target' => '/repos/{owner}/{repository}/issues',
            'format' => BodyFormat::Json,
            'isRead' => false,
            'signIn' => [$credential],
            'fields' => [
                ActionFieldData::named('owner', ActionPosition::Path, true, $name),
                ActionFieldData::named('repository', ActionPosition::Path, true, $name),
                ActionFieldData::named('title', ActionPosition::Body, true, [
                    'type' => 'string',
                    'maxLength' => self::TITLE_LIMIT,
                ]),
                ActionFieldData::named('body', ActionPosition::Body, true, [
                    'type' => 'string',
                    'maxLength' => self::TEXT_LIMIT,
                ]),
            ],
        ]);
    }
}
