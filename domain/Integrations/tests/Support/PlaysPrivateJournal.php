<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Models\User;
use Domain\Integrations\Commands\RequestUpdateUse\RequestUpdateUseCommand;
use Domain\Integrations\Commands\SetUpdateUse\SetUpdateUseCommand;
use Domain\Integrations\Data\SetUpdateUseData;
use Domain\Integrations\Enums\UpdateUse;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\EngineTestCase;

/**
 * Plays the repository the journal comes from on GitHub, with owners of the journal who have an account there.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait PlaysPrivateJournal
{
    use SeedsIntegrations;

    /**
     * Plays the repository, which these tokens read; a public one everybody reads.
     */
    private function playJournalRepository(bool $isPrivate = true, string ...$readers): void
    {
        config(['journal.release.repository' => 'https://github.com/octo-test/journal']);

        $isRead = static fn (Request $request): bool => ! $isPrivate || array_any(
            $readers,
            static fn (string $reader): bool => $request->hasHeader('Authorization', "Bearer {$reader}"),
        );

        Http::fake(['api.github.com/repos/octo-test/journal' => static fn (Request $request) => Http::response(
            ['private' => $isPrivate],
            $isRead($request) ? 200 : 404,
        )]);

        $this->fakeGithub();
        $this->fakeSecrets();
    }

    /**
     * Makes the user an owner of the journal.
     */
    private function makeOwner(Actor $user): Actor
    {
        User::query()->whereKey($user->actorId())->update(['is_owner' => true]);

        return $user;
    }

    /**
     * Has the user choose whether updates may use the account.
     */
    private function chooseUpdateUse(
        Actor $user,
        IntegrationAccountResource $account,
        UpdateUse $use = UpdateUse::Allowed,
    ): void {
        $this->dispatch(new RequestUpdateUseCommand($account->id));

        $this->asActor($user, fn () => $this->dispatch(
            new SetUpdateUseCommand($account->id, SetUpdateUseData::new($use)),
        ));
    }

    /**
     * The account as it is stored now.
     */
    private function stored(IntegrationAccountResource $account): IntegrationAccount
    {
        return IntegrationAccount::query()->findOrFail($account->id);
    }
}
