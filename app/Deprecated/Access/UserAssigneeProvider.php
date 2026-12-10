<?php

declare(strict_types=1);

namespace App\Deprecated\Access;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Assignments\Contracts\Assignee;
use App\Deprecated\Assignments\Contracts\AssigneeProvider;
use App\Deprecated\Assignments\CursorPage;
use App\Deprecated\Assignments\Exceptions\AssigneeUnavailable;
use App\Messages\Contracts\AdmittedAudience;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Assign\AssigneeName;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\IdListPage;
use Illuminate\Contracts\Auth\Access\Gate;
use PhpOption\Option;

/**
 * Users as holders of work: only a user the journal admits now may receive work, and names are display names, never an
 * email, so a previous owner keeps their name on the records they held.
 *
 * @deprecated
 */
final readonly class UserAssigneeProvider implements AssigneeProvider
{
    public function __construct(
        private CurrentActor $actors,
        private Gate $gate,
        private AdmittedAudience $recipients,
    ) {}

    /**
     * @throws AssigneeUnavailable
     */
    public function requireEligible(AssigneeIdentity $recipient): Assignee
    {
        $this->actors->actor();

        $user = UserResolver::option($recipient->id)->locked()->resolve();

        return $this->admitted($user, $recipient);
    }

    public function requireExclusive(AssigneeIdentity $recipient): Assignee
    {
        return $this->requireEligible($recipient);
    }

    /**
     * @throws AssigneeUnavailable
     */
    /**
     * @param  Option<User>  $user
     */
    private function admitted(Option $user, AssigneeIdentity $recipient): User
    {
        $unavailable = AssigneeUnavailable::forActor($recipient);

        return $user->filter($this->usesJournal(...))->getOrThrow($unavailable);
    }

    /**
     * @param  list<AssigneeIdentity>  $actors
     * @return list<AssigneeName>
     */
    public function names(array $actors): array
    {
        $this->actors->actor();
        $userIds = array_map(fn (AssigneeIdentity $actor) => $actor->id, $actors);
        $uniqueIds = array_unique($userIds);
        $ids = array_values($uniqueIds);

        $users = UserResolver::collection($ids)->resolve();

        return [...$users->map(fn (User $user) => self::nameOf($user))];
    }

    /**
     * @return CursorPage<AssigneeName>
     */
    public function eligible(IdListPage $page): CursorPage
    {
        $this->actors->actor();

        $ids = $this->userIdsAfter($page);
        $shownIds = array_slice($ids, 0, $page->limit);

        $names = $this->names(array_map(fn (string $id) => new AssigneeIdentity(User::storedType(), $id), $shownIds));
        $nextAfterId = $this->nextAfterId(count($ids) > $page->limit, $shownIds);

        return new CursorPage(
            $names,
            $nextAfterId,
        );
    }

    private static function nameOf(User $user): AssigneeName
    {
        return new AssigneeName(AssigneeIdentity::of($user), $user->name);
    }

    /**
     * @param  string|list<string>  ...$shownIds
     */
    private function nextAfterId(bool $hasMore, array|string ...$shownIds): string|null
    {
        $flatShownIds = IdList::flatten($shownIds);

        if ($this->hasNoNextAssigneePage($hasMore, $flatShownIds)) {
            return null;
        }

        return max($flatShownIds);
    }

    /**
     * The ids of the users past the page's last id, in order.
     *
     * @return list<string>
     */
    private function userIdsAfter(IdListPage $page): array
    {
        $userIds = array_filter(
            $this->recipients->userIds(),
            fn (string $id) => $page->afterId === null || $id > $page->afterId,
        );

        $ids = array_values($userIds);
        sort($ids);

        return $ids;
    }

    /**
     * Whether the user is the owner who uses the journal.
     */
    private function usesJournal(User $user): bool
    {
        return $this->gate->forUser($user)->allows('useJournal', User::class);
    }

    /**
     * @param  array<array-key, mixed>  $shownIds
     *
     * @phpstan-assert-if-false !=array{} $shownIds
     */
    private function hasNoNextAssigneePage(bool $hasMore, array|string ...$shownIds): bool
    {
        $flatShownIds = IdList::flatten($shownIds);

        return ! $hasMore || $flatShownIds === [];
    }
}
