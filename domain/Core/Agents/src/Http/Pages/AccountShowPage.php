<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Http\Layouts\AccountsPageLayout;
use Domain\Core\Agents\Http\Requests\AccountRequest;
use Domain\Core\Agents\Http\Resolvers\AccountReaderResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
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

    #[DataResolver(AccountReaderResolver::class)]
    public ClosureLazy|RecordReaderData $reader;
}
