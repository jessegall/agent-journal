<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Access\Models\User;
use App\Agents\Enums\AccessType;
use App\Http\Contracts\ListAudience as ListAudienceContract;
use App\Http\Dtos\ListSubject;
use App\Resolvers\Access\UserResolver;
use App\Support\IdList;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Model;

/**
 * Asks the read policy of the model that owns a list for each user; a list no module registered keeps its users.
 */
final readonly class ListAudience implements ListAudienceContract
{
    public function __construct(private Gate $gate, private ListReadRegistry $lists) {}

    public function admittedTo(ListSubject $subject, array|string ...$userIds): array
    {
        $flatIds = IdList::flatten($userIds);

        return $this->lists->modelOf($subject->data)
            ->map(fn (string $model): array => $this->readersOf($model, $flatIds))
            ->getOrElse($flatIds);
    }

    /**
     * @param  class-string<Model>  $model
     * @param  string|list<string>  ...$userIds
     * @return list<string>
     */
    private function readersOf(string $model, array|string ...$userIds): array
    {
        $users = UserResolver::collection(...$userIds)->resolve();
        $readers = $users->filter(fn (User $user): bool => $this->canRead($user, $model));

        return array_values($readers->map(static fn (User $user): string => $user->id)->all());
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function canRead(User $user, string $model): bool
    {
        return $this->gate->forUser($user)->allows(AccessType::Read->ability(), $model);
    }
}
