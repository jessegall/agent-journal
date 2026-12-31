<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Settings\Events\SettingEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\AccountChatsData;
use Domain\Integrations\Data\AccountSkillsData;
use Domain\Integrations\Data\IntegrationOverviewData;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Events\IntegrationCallEvent;
use Domain\Integrations\Events\RepositoryRequestEvent;
use Domain\Integrations\Http\Layouts\IntegrationsPageLayout;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Http\Requests\IntegrationShowRequest;
use Domain\Integrations\Http\Resolvers\AccountChatsResolver;
use Domain\Integrations\Http\Resolvers\AccountSkillsReader;
use Domain\Integrations\Http\Resolvers\IntegrationOverviewResolver;
use Domain\Integrations\Models\IntegrationAccount;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One integration account beside the list: with the line that connects it while it waits and its imports, or with what a
 * described one offers, its history and its last calls. Opening it changes nothing.
 */
#[TypeScript]
#[PageRequest(IntegrationShowRequest::class)]
#[Policy(IntegrationAccount::class, Authorize::Read)]
#[Route('/integrations/{integration}', 'integrations.show')]
final class IntegrationShowPage extends IntegrationsPageLayout
{
    use HasRecordReader;
    use SendsRecordParts;

    #[Hidden, FromContainer(IntegrationRequest::class)]
    public IntegrationRequest $request;

    #[RecordReader(IntegrationRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * What a described integration offers, its history and its last calls; none for any other.
     *
     * @var LiveProp|Option<IntegrationOverviewData>
     */
    #[DataResolver(IntegrationOverviewResolver::class, reloadSignals: [
        IntegrationAccountEvent::class,
        IntegrationCallEvent::class,
    ])]
    public LiveProp|Option $overview;

    /**
     * What the account is in chats, for its user; none for anyone else.
     *
     * @var LiveProp|Option<AccountChatsData>
     */
    #[DataResolver(
        AccountChatsResolver::class,
        reloadSignals: [IntegrationAccountEvent::class, RepositoryRequestEvent::class, SettingEvent::class],
    )]
    public LiveProp|Option $chats;

    /**
     * The skills that are read before the account is used, for a user who may change them.
     *
     * @var LiveProp|Option<AccountSkillsData>
     */
    #[DataResolver(AccountSkillsReader::class)]
    public LiveProp|Option $skills;

    /**
     * The reader of a described integration, which shows its overview, or that of any other account.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        if (Option::fromValue($this->request->account()->describedService)->isEmpty()) {
            return self::relativeComponent('components/reader/AccountReader');
        }

        return self::relativeComponent('components/reader/IntegrationReader');
    }
}
