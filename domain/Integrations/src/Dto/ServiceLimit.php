<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Options\Option;
use Domain\Integrations\Enums\ChatAccountAccess;

/**
 * What the lists that hold for an agent leave it: without any list everything its chats allow, else only what is on all.
 */
final readonly class ServiceLimit
{
    /**
     * @param  bool  $isLimited  whether any list holds
     * @param  array<string, ChatAccountAccess>  $accesses  by the id of the account
     */
    public function __construct(private bool $isLimited = false, private array $accesses = []) {}

    /**
     * The limit with one more list: an account stays when both name it, with the stricter access.
     *
     * @param  array<string, ChatAccountAccess>  $list  by the id of the account
     * @return self
     */
    public function narrowedBy(array $list): self
    {
        if (! $this->isLimited) {
            return new self(true, $list);
        }

        $both = [];

        foreach (array_intersect_key($this->accesses, $list) as $accountId => $access) {
            $both[$accountId] = $access->stricterWith($list[$accountId]);
        }

        return new self(true, $both);
    }

    /**
     * The ids of the accounts the lists leave; none when no list holds, so every account may be used.
     *
     * @return Option<list<string>>
     */
    public function listedIds(): Option
    {
        $open = array_filter($this->accesses, static fn (ChatAccountAccess $access): bool => $access->isNot(
            ChatAccountAccess::Off,
        ));

        return Option::when($this->isLimited, static fn (): array => array_keys($open));
    }

    /**
     * Whether the agent may use the account at all.
     */
    public function allows(string $accountId): bool
    {
        if (! $this->isLimited) {
            return true;
        }

        return ($this->accesses[$accountId] ?? ChatAccountAccess::Off)->isNot(ChatAccountAccess::Off);
    }

    /**
     * What the agent may do with the account where its chats allow this.
     */
    public function accessOf(string $accountId, ChatAccountAccess $ofChats): ChatAccountAccess
    {
        if (! $this->isLimited) {
            return $ofChats;
        }

        return $ofChats->stricterWith($this->accesses[$accountId] ?? ChatAccountAccess::Off);
    }

    /**
     * Whether the account waits for approval for each change, also where the chats allow it at once.
     */
    public function asksFirst(string $accountId): bool
    {
        return $this->isLimited && ($this->accesses[$accountId] ?? ChatAccountAccess::Off)
            ->is(ChatAccountAccess::NeedsApproval);
    }
}
