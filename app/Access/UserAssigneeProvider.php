<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Models\User;
use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\Assignee;
use App\Assignments\Contracts\AssigneeProvider;
use App\Assignments\CursorPage;
use App\Assignments\Exceptions\AssigneeUnavailable;
use App\Messages\Contracts\AdmittedAudience;
use App\Resolvers\Access\UserResolver;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssigneeName;
use App\Support\IdListPage;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Auth\Access\Gate;
use PhpOption\Option;

/**
 * Users as holders of work: only a user the journal admits now may receive work, and names are display names, never an
 * email, so a previous owner keeps their name on the records they held.
 */
final readonly class UserAssigneeProvider implements AssigneeProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private UserResolver $user,

        // ----------[ Dependencies ]----------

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
        $this->actors->actor();

        $user = UserResolver::option($recipient->id)->locked()->resolve();

        return $this->admitted($user, $recipient);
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

        $users = $this->user->byIdAmong($ids)->many()->resolve();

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
        $nextAfterId = $this->nextAfterId($shownIds, count($ids) > $page->limit);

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
     * @param  list<string>  $shownIds
     */
    private function nextAfterId(array $shownIds, bool $hasMore): string|null
    {
        if ($this->hasNoNextAssigneePage($hasMore, $shownIds)) {
            return null;
        }

        return max($shownIds);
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
    private function hasNoNextAssigneePage(bool $hasMore, array $shownIds): bool
    {
        return ! $hasMore || $shownIds === [];
    }
}
