<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Projects\Models\Project;
use Illuminate\Contracts\Session\Session;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The project the setup is connecting, kept in the session from the step that makes it to the step that sees it linked.
 */
final class SetupProjectData extends JournalData
{
    private const string SESSION_KEY = 'setup.project';

    public function __construct(
        #[Ulid]
        public readonly string $projectId,
    ) {}

    /**
     * The project the setup is connecting; none before it made one.
     *
     * @param  Session  $session
     * @return Option<self>
     */
    public static function fromSession(Session $session): Option
    {
        return Option::fromValue($session->get(self::SESSION_KEY))->map(self::from(...));
    }

    /**
     * The project the setup is connecting while no folder is linked to it; none once one is, or when it is gone.
     *
     * @param  Session  $session
     * @return Option<Project>
     */
    public static function findUnlinked(Session $session): Option
    {
        return self::fromSession($session)
            ->flatMap(static fn (self $kept): Option => Project::findById($kept->projectId))
            ->filterNot(static fn (Project $project): bool => $project->isLinked());
    }

    /**
     * Forgets the project the setup was connecting.
     */
    public static function forgetIn(Session $session): void
    {
        $session->forget(self::SESSION_KEY);
    }

    /**
     * Keeps the project for the next steps.
     */
    public function keepIn(Session $session): void
    {
        $session->put(self::SESSION_KEY, $this->toArray());
    }
}
