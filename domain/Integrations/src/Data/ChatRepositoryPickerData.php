<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\ChatDomain;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The repositories a user can put on the list of a chat.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatRepositoryPickerData extends JournalData
{
    /**
     * @param  list<RepositoryGroupData>  $groups
     * @param  bool  $isCutOff  whether an account reads more than are listed
     * @param  Option<string>  $failure  why an account could not list its own
     * @param  Option<string>  $notReached  the pasted address none of the accounts reaches
     * @param  bool  $isPending  whether a worker still reads at a service
     * @param  Option<string>  $address  the pasted address this answers; none for the whole list
     */
    public function __construct(
        #[DataCollectionOf(RepositoryGroupData::class)]
        public readonly array $groups,
        public readonly bool $isCutOff,
        public readonly Option $failure,
        public readonly Option $notReached,
        public readonly bool $isPending = false,
        public readonly Option $address = new None(),
    ) {}

    /**
     * The same answer, for the address that was asked about.
     */
    public function answering(string $address): self
    {
        return clone ($this, ['address' => Option::fromValue($address)]);
    }

    /**
     * The repositories by group, and whether there are more than these.
     *
     * @param  list<RepositoryGroupData>  $groups
     * @param  bool  $isCutOff
     * @param  bool  $isPending
     * @return self
     */
    public static function ofGroups(array $groups, bool $isCutOff = false, bool $isPending = false): self
    {
        return new self($groups, $isCutOff, new None(), new None(), $isPending);
    }

    /**
     * The groups that could be read, and why the others could not.
     *
     * @param  list<RepositoryGroupData>  $groups
     * @param  string  $failure
     * @return self
     */
    public static function failed(array $groups, string $failure): self
    {
        return new self($groups, false, new Some($failure), new None());
    }

    /**
     * No repository, as no account of the viewer reaches the one at the address.
     */
    public static function notReached(string $repository): self
    {
        return new self([], false, new None(), new Some($repository));
    }
}
