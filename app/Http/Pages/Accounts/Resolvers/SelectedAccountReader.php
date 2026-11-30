<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Accounts\AccountList;
use App\Http\Components\Notice\Enums\NoticeTone;
use App\Http\Components\Notice\Notice;
use App\Http\Pages\Accounts\AccountsIndex;
use App\Http\Pages\Accounts\Partials\Reader;
use App\Http\Requests\Profiles\AccountsInput;
use App\Web\Contracts\SlotReader;
use App\Web\Creation\SurfaceContext;
use App\Web\Creation\SurfacePayload;
use App\Web\Declarations\ComponentSlot;

final readonly class SelectedAccountReader implements SlotReader
{
    public function __construct(private AccountList $accounts, private AccountsIndex $layout) {}

    public function validate(SurfaceContext $context, ComponentSlot $slot): AccountsInput
    {
        return new SurfacePayload($context, [])->validatedInput(AccountsInput::class);
    }

    public function read(SurfaceContext $context, ComponentSlot $slot): Reader
    {
        $input = $context->validatedSlotInput(AccountsInput::class);

        $account = $input->account === null || $input->isAdding
            ? null
            : $this->accounts->reader($input->account, $input->usagePage);

        $body = $account === null
            ? Notice::from(['key' => 'empty', 'title' => 'No account selected.', 'tone' => NoticeTone::Empty])
            : $this->layout->readerOf($account);

        return Reader::from(['key' => $input->account ?? 'account', 'body' => $body]);
    }
}
