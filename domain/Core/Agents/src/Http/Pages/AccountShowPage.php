<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Http\Layouts\AccountsPageLayout;
use Domain\Core\Agents\Http\Requests\AccountRequest;
use Domain\Core\Agents\Http\Resolvers\AccountReaderResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One account beside the list, with the agents that run on it.
 */
#[TypeScript]
#[Route('/accounts/{account}', 'accounts.show')]
final class AccountShowPage extends AccountsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(AccountRequest::class)]
    public AccountRequest $request;

    #[DataResolver(AccountReaderResolver::class, invalidatedBy: [AccountEvent::class, AgentEvent::class])]
    public LiveProp|RecordReaderData $reader;
}
