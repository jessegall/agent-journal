<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Join;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\JoinGuard;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Requests\JoinPageRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Support\JoinLink;
use App\Models\User;
use Illuminate\Http\Request;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the link of an owner leads an added user: they choose a password, which signs them in.
 */
#[TypeScript]
#[PageRequest(JoinPageRequest::class)]
#[Route('/join/{user}', 'join', ['guest', 'signed:relative', JoinGuard::class])]
final class JoinPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(Request::class)]
    public Request $visit;

    #[Hidden, FromContainer(JoinLink::class)]
    public JoinLink $links;

    #[Computed]
    public ClosureLazy|string $passwordLabel {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.password.password_label'));
    }

    #[Computed]
    public ClosureLazy|string $passwordHint {
        get => Lazy::closure(fn (): string => __('core.pages.setups.first_account.password.password_hint'));
    }

    #[Computed]
    public ClosureLazy|string $creatingLabel {
        get => Lazy::closure(fn (): string => __('core.pages.join.joining_label'));
    }

    /**
     * Where the password is sent to join.
     */
    #[Computed]
    public ClosureLazy|string $createHref {
        get => Lazy::closure(fn (): string => $this->links->sendsTo($this->user()));
    }

    /**
     * The page requests a password as the first account's does.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Password';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.pages.join.title', ['name' => $this->user()->first_name]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function headerTitle(): string
    {
        return __('core.pages.join.header_title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('core.pages.join.line', ['email' => $this->user()->email]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => __('core.pages.join.primary.label')]));
    }

    /**
     * The user the address of the page is for.
     *
     * @return User
     */
    private function user(): User
    {
        $route = $this->visit->route();
        $userId = (string) $route?->originalParameter('user');

        return User::query()->findOrFail($userId);
    }
}
