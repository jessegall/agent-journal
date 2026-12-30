<?php

declare(strict_types=1);

namespace App\Http\Actions;

use App\Authorization\CommandAuthorizer;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Http\Contracts\PageCommandGuard;
use App\Http\Exceptions\ActionRefused;
use App\Http\Exceptions\RecordHidden;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Decides whether the signed-in user may run a command from a page. What nobody decides about is refused.
 */
final readonly class PageCommandAccess
{
    public function __construct(
        private Journal $journal,
        private CurrentActor $current,
        private JournalOwners $owners,
        private CommandAuthorizer $authorizer,
        private ReflectorFactory $reflectors,
    ) {}

    /**
     * Whether a page may run commands of the class at all.
     *
     * @param  class-string<Command>  $command
     * @return bool
     */
    public function isForPages(string $command): bool
    {
        return $this->reflectors->make($command)->hasAttribute(PageCommand::class);
    }

    /**
     * Where the user is once the command is done.
     *
     * @param  class-string<Command>  $command
     * @return PageOutcome
     */
    public function outcomeOf(string $command): PageOutcome
    {
        return $this->reflectors->make($command)->findAttribute(PageCommand::class)
            ->map(static fn (PageCommand $page): PageOutcome => $page->outcome)
            ->getOrElse(PageOutcome::SamePage);
    }

    /**
     * Refuses a command that is not for pages, or not for the user, with the answer for one that does not exist. Who reads
     * the record is told that they may not change it.
     */
    public function assertAllowed(Command $command): void
    {
        $user = $this->current->actor();

        $allowed = $this->reflectors->make($command::class)
            ->findAttribute(PageCommand::class)
            ->filter(fn (PageCommand $page): bool => $this->isWithin($page->access, $command, $user))
            ->filter(fn (): bool => $this->isAllowedByGuards($command, $user));

        if ($allowed->isEmpty()) {
            $this->tellReader($command, $user);

            throw new NotFoundHttpException();
        }

        $this->authorize($command, $user);
    }

    /**
     * Whether no guard refuses the signed-in user the command, for a place that offers it before it is run.
     */
    public function passesGuards(Command $command): bool
    {
        return $this->isAllowedByGuards($command, $this->current->actor());
    }

    /**
     * Refuses who reads the records of the command with the reason, so they stay on their page.
     */
    private function tellReader(Command $command, Actor $user): void
    {
        if ($this->isForPages($command::class) && $this->authorizer->allowsReading($command, $user)) {
            throw ActionRefused::forReader();
        }
    }

    /**
     * Whether the user is one of those the access is for; for access by records, whether anything decides about them.
     */
    private function isWithin(PageAccess $access, Command $command, Actor $user): bool
    {
        return match ($access) {
            PageAccess::Everyone => true,
            PageAccess::Owners => $this->owners->includes($user),
            PageAccess::Records => $this->isDecided($command::class),
        };
    }

    /**
     * Whether a policy or a guard decides about the commands of the class.
     *
     * @param  class-string<Command>  $command
     * @return bool
     */
    public function isDecided(string $command): bool
    {
        if ($this->policiesOf($command) !== []) {
            return true;
        }

        return array_any($this->guards(), static fn (PageCommandGuard $guard): bool => $guard->guards($command));
    }

    /**
     * Whether no guard refuses the user the command.
     */
    private function isAllowedByGuards(Command $command, Actor $user): bool
    {
        return array_all($this->guards(), static fn (PageCommandGuard $guard): bool => $guard->allows($command, $user));
    }

    /**
     * Refuses the command unless each policy it names allows the user its records.
     */
    private function authorize(Command $command, Actor $user): void
    {
        foreach ($this->policiesOf($command::class) as $policy) {
            try {
                $this->authorizer->authorize($command, $policy, $user);
            } catch (ModelNotFoundException|RecordMissing $missing) {
                throw RecordHidden::because($missing);
            } catch (AuthorizationException $refused) {
                $this->tellReader($command, $user);

                throw RecordHidden::because($refused);
            }
        }
    }

    /**
     * The policies the command names.
     *
     * @param  class-string<Command>  $command
     * @return list<Policy>
     */
    private function policiesOf(string $command): array
    {
        return [...$this->reflectors->make($command)->attributes(Policy::class)];
    }

    /**
     * The guards of the domains.
     *
     * @return list<PageCommandGuard>
     */
    private function guards(): array
    {
        return [...$this->journal->extensions()->implementing(PageCommandGuard::class)->make()];
    }
}
