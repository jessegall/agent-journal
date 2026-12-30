<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Commands\AddChatRepository\AddChatRepositoryCommand;
use Domain\Integrations\Commands\RemoveChatRepository\RemoveChatRepositoryCommand;
use Domain\Integrations\Data\AccountRepositoryData;
use Domain\Integrations\Data\ChatRepositoryPickerData;
use Domain\Integrations\Data\RepositoryGroupData;
use Domain\Integrations\Data\RepositoryOptionData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\ProviderRead;
use Domain\Integrations\Enums\RepositoryReach;
use Domain\Integrations\Http\Requests\ChatIntegrationsRequest;
use Domain\Integrations\Http\Support\ChatAccountLineReader;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Policies\ChatRepositoryPolicy;
use Domain\Integrations\Support\AccountRepositoryReader;
use Domain\Integrations\Support\LookUpLimiter;
use Domain\Integrations\Support\ProviderReadCache;
use Domain\Integrations\Support\UserAccess;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

/**
 * The repositories the viewer can put on the list of the chat: those of projects first, then what their accounts read by
 * owner, or the one at an address they pasted.
 *
 * @implements PageResolver<ChatRepositoryPickerData>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatRepositoryPickerResolver implements PageResolver
{
    public function __construct(
        private ChatIntegrationsRequest $request,
        private CurrentActor $current,
        private ChatAccountLineReader $accounts,
        private ChatRepositoryPolicy $policy,
        private UserAccess $access,
        private AccountRepositoryReader $repositories,
        private LookUpLimiter $limiter,
        private ProviderReadCache $reads,
    ) {}

    /**
     * The broadcasts after which a read for one of the accounts has ended.
     *
     * @return list<string>
     */
    public function events(): array
    {
        return $this->reads->eventsOf($this->accounts());
    }

    /**
     * The groups, with why one could not be read.
     */
    #[Override]
    public function resolve(): ChatRepositoryPickerData
    {
        return $this->groups()->answering($this->request->typedAddress());
    }

    /**
     * The groups of the whole list, or the one of the pasted address.
     */
    private function groups(): ChatRepositoryPickerData
    {
        $accounts = $this->accounts();

        foreach ($this->request->address() as $address) {
            return $this->lookedUp($address, $accounts);
        }

        $ofGithub = array_filter($accounts, static fn (IntegrationAccount $account): bool => $account->isOfGithub());

        $groups = $this->projectGroup(array_values($ofGithub));
        $permits = [];
        $isPending = false;
        $failures = [];

        foreach ($accounts as $account) {
            try {
                $permit = $this->access->permitFor($this->current->actor(), $account);

                $permits[] = $permit;

                $listed = $this->repositories->repositoriesOf($permit);
                $groups = [...$groups, ...$this->groupsOf($account, $listed->getOrElse([]))];
                $isPending = $isPending || $listed->isEmpty();
            } catch (DomainRefusal $refusal) {
                $failures[] = $refusal->getMessage();
            }
        }

        foreach ($failures as $failure) {
            return ChatRepositoryPickerData::failed($groups, $failure);
        }

        $isCutOff = $this->isAnyCutOff($permits);

        return ChatRepositoryPickerData::ofGroups($groups, $isCutOff, $isPending);
    }

    /**
     * Whether one of the accounts of the permits may read more repositories than are listed.
     *
     * @param  list<KeyPermit>  $permits
     * @return bool
     */
    private function isAnyCutOff(array $permits): bool
    {
        return array_any($permits, $this->repositories->isCutOff(...));
    }

    /**
     * The repository at the address, unless the viewer looks up too many at once.
     *
     * @param  RepositoryAddress  $address
     * @param  list<IntegrationAccount>  $accounts
     * @return ChatRepositoryPickerData
     */
    private function lookedUp(RepositoryAddress $address, array $accounts): ChatRepositoryPickerData
    {
        return $this->limiter->during(
            $this->current->actor()->actorId(),
            fn (): ChatRepositoryPickerData => $this->foundAt($address, $accounts),
        )->getOrElse(ChatRepositoryPickerData::failed([], __('integrations.chat_panel.look_up_busy')));
    }

    /**
     * The one repository at the address, when an account of the viewer reaches it.
     *
     * @param  RepositoryAddress  $address
     * @param  list<IntegrationAccount>  $accounts
     * @return ChatRepositoryPickerData
     */
    private function foundAt(RepositoryAddress $address, array $accounts): ChatRepositoryPickerData
    {
        $repository = $address->displayName();

        $isPending = false;

        foreach ($accounts as $account) {
            if (! $account->isOnServerOf($address)) {
                continue;
            }

            $reaches = $this->reaches($account, $address);
            $isPending = $isPending || $reaches->is(RepositoryReach::Reading);

            if ($reaches->is(RepositoryReach::Reached)) {
                $option = $this->optionOf($repository, $repository);

                $group = RepositoryGroupData::from([
                    'key' => 'found',
                    'name' => new None(),
                    'addHref' => $this->addHrefOf($account),
                    'options' => [$option],
                ]);

                return ChatRepositoryPickerData::ofGroups([$group]);
            }
        }

        if ($isPending) {
            return ChatRepositoryPickerData::ofGroups([], isPending: true);
        }

        return ChatRepositoryPickerData::notReached($repository);
    }

    /**
     * Whether the service shows the repository to the account.
     */
    private function reaches(IntegrationAccount $account, RepositoryAddress $address): RepositoryReach
    {
        try {
            $permit = $this->access->permitFor($this->current->actor(), $account);

            return $this->reads->get(ProviderRead::Rights, $permit, $address->displayName())
                ->map(RepositoryReach::ofAnswer(...))
                ->getOrElse(RepositoryReach::Reading);
        } catch (DomainRefusal) {
            return RepositoryReach::NotReached;
        }
    }

    /**
     * The repositories projects use an account of the viewer for; none without one.
     *
     * @param  list<IntegrationAccount>  $accounts
     * @return list<RepositoryGroupData>
     */
    private function projectGroup(array $accounts): array
    {
        $repositories = ProjectGithubAccount::query()
            ->forAccounts(array_map(static fn (IntegrationAccount $account): string => $account->id, $accounts))
            ->oldest('id')
            ->pluck('repository')
            ->map(static fn (string $repository): string => mb_strtolower($repository))
            ->unique()
            ->values()
            ->all();

        if ($repositories === []) {
            return [];
        }

        $options = array_map(fn (string $name): RepositoryOptionData => $this->optionOf($name, $name), $repositories);

        return [RepositoryGroupData::from([
            'key' => 'projects',
            'name' => __('integrations.chat_panel.projects'),
            'addHref' => $this->addHrefOf($accounts[0]),
            'options' => $options,
        ])];
    }

    /**
     * What the account reads by owner, each group beginning with everything of that owner.
     *
     * @param  IntegrationAccount  $account
     * @param  list<AccountRepositoryData>  $repositories
     * @return list<RepositoryGroupData>
     */
    private function groupsOf(IntegrationAccount $account, array $repositories): array
    {
        $byOwner = new Collection($repositories)->groupBy(
            static fn (AccountRepositoryData $repository): string => Str::beforeLast($repository->fullName, '/'),
        );

        return $byOwner->map(fn (Collection $found, string $owner): RepositoryGroupData => RepositoryGroupData::from([
            'key' => "{$account->id}/{$owner}",
            'name' => $owner,
            'addHref' => $this->addHrefOf($account),
            'options' => [
                $this->wholeOwnerOf($account->repositoryHost(), $owner),
                ...$found->map($this->optionIn(...)),
            ],
        ]))->values()->all();
    }

    /**
     * One repository of an owner, by its name alone.
     */
    private function optionIn(AccountRepositoryData $repository): RepositoryOptionData
    {
        $note = Option::when($repository->isReadOnly, static fn (): string => __('integrations.chat_panel.read_only'));

        return $this->optionOf(
            $repository->fullName,
            Str::afterLast($repository->fullName, '/'),
            Option::fromValue($repository->line),
            $note,
        );
    }

    /**
     * A repository to tick.
     *
     * @param  string  $repository
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  Option<string>  $note
     * @return RepositoryOptionData
     */
    private function optionOf(
        string $repository,
        string $label,
        Option $line = new None(),
        Option $note = new None(),
    ): RepositoryOptionData {
        $listed = RepositoryAddress::typed($repository)
            ->flatMap($this->listedAt(...));

        $removeHref = $listed->flatMap($this->removeHrefOf(...));

        return RepositoryOptionData::from([
            'repository' => $repository,
            'label' => $label,
            'isWholeOwner' => false,
            'line' => $line,
            'note' => $note,
            'removeHref' => $removeHref,
            'isListed' => $listed->isDefined(),
        ]);
    }

    /**
     * Every repository of the owner at the server to tick.
     */
    private function wholeOwnerOf(string $host, string $owner): RepositoryOptionData
    {
        $repository = Str::after($owner, "{$host}/");

        $listed = $this->listed()->first(
            static fn (ChatRepository $line): bool => $line->isForAllOf($host, $repository),
        );

        return RepositoryOptionData::from([
            'repository' => $repository,
            'label' => __('integrations.chat_panel.of_owner', ['owner' => $owner]),
            'isWholeOwner' => true,
            'line' => __('integrations.chat_panel.new_ones_too'),
            'note' => new None(),
            'removeHref' => Option::fromValue($listed)->flatMap($this->removeHrefOf(...)),
            'isListed' => $listed !== null,
        ]);
    }

    /**
     * The address that takes the line off the list; none for who may not.
     *
     * @param  ChatRepository  $line
     * @return Option<string>
     */
    private function removeHrefOf(ChatRepository $line): Option
    {
        $href = ReaderActionAddress::of(RemoveChatRepositoryCommand::class, $line->id);

        return Option::when($this->policy->delete($this->current->actor(), $line), $href);
    }

    /**
     * The address that puts a repository on the list for the account.
     */
    private function addHrefOf(IntegrationAccount $account): string
    {
        $values = ['inboxId' => $this->request->recordId()];

        return ReaderActionAddress::of(AddChatRepositoryCommand::class, $account->id, $values);
    }

    /**
     * The accounts of the viewer that open the list of the chat.
     *
     * @return list<IntegrationAccount>
     */
    private function accounts(): array
    {
        $chatId = $this->request->recordId();
        $viewer = $this->current->actor();

        return array_values(array_filter(
            $this->accounts->accountsIn($chatId, $viewer),
            fn (IntegrationAccount $account): bool => $account->isOwnedBy($viewer)
                && $account->givesGitAccess()
                && $this->accounts->accessOf($account, $chatId)->is(ChatAccountAccess::Chosen),
        ));
    }

    /**
     * The list of the chat.
     *
     * @return Collection<int, ChatRepository>
     */
    private function listed(): Collection
    {
        return once(fn (): Collection => ChatRepository::query()
            ->listedIn($this->request->recordId())
            ->get()
            ->toBase());
    }

    /**
     * The line the chat lists for the address, when it lists one.
     *
     * @param  RepositoryAddress  $address
     * @return Option<ChatRepository>
     */
    private function listedAt(RepositoryAddress $address): Option
    {
        return Option::fromValue($this->listed()->first(self::isLineFor(?, $address)));
    }

    /**
     * Whether the line is for the address.
     */
    private static function isLineFor(ChatRepository $line, RepositoryAddress $address): bool
    {
        return $line->isFor($address);
    }
}
