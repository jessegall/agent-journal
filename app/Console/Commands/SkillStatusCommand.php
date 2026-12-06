<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\Exceptions\ConsoleOwnerMissing;
use App\Resolvers\Skills\AuthenticatedSkillStatusResolver;
use App\Resolvers\Skills\SessionSkillsResolver;
use App\Resolvers\Skills\SessionSkillStatusResolver;
use App\Skills\Data\GenerationReport;
use App\Skills\Data\HandedSkillsReport;
use App\Skills\Data\SkillStatus;
use App\Skills\Dtos\SessionSkillStatus;
use App\Skills\Exceptions\SkillSessionHidden;
use App\Skills\SkillAuthoringService;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Console\Command;

/**
 * Shows the journal's owner what skills each session was handed: the newest generation, each session's generation and
 * keys, and for one session every skill with its selection and whether it changed since the start.
 */
final class SkillStatusCommand extends Command
{
    protected $signature = 'skill:status
        {--session= : Only this session}
        {--json : Print the status as JSON}';

    protected $description = 'Show the skill generation and the skills each session was handed';

    public function handle(
        SkillAuthoringService $authoring,
        #[Resolver]
        AuthenticatedSkillStatusResolver $authenticatedStatus,
    ): int {
        try {
            return $authoring->within(fn () => $this->printRequested($authenticatedStatus));
        } catch (ConsoleOwnerMissing $refusal) {
            $this->error($refusal->getMessage());

            return self::FAILURE;
        }
    }

    private function printRequested(AuthenticatedSkillStatusResolver $authenticatedStatus): int
    {
        $session = $this->option('session');

        try {
            $status = $this->status($session, $authenticatedStatus);
            $skills = $this->skills($session);
        } catch (SkillSessionHidden $hidden) {
            $this->error($hidden->getMessage());

            return self::FAILURE;
        }

        if ($this->option('json')) {
            $json = json_encode(
                [...$status->jsonSerialize(), 'skills' => $skills],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
            );

            $this->line($json);

            return self::SUCCESS;
        }

        $this->printStatus($status);
        $this->printSkills($skills);

        return self::SUCCESS;
    }

    /**
     * @param  list<SessionSkillStatus>  $skills
     */
    private function printSkills(array $skills): void
    {
        if ($skills === []) {
            return;
        }

        $records = array_map(fn (SessionSkillStatus $skill) => [
            $skill->key,
            $skill->storedRevision === null ? 'shipped' : (string) $skill->storedRevision,
            self::digestText($skill->generatedDigest),
            $skill->isSelected ? 'yes' : "no: {$skill->selectionReason}",
            $skill->handedText(),
            $skill->hasChanged ? 'yes' : 'no',
            $skill->lastReadText(),
            $skill->isStillToRead ? 'yes' : 'no',
        ], $skills);

        $this->table(
            [
                'Skill',
                'Stored revision',
                'Generated',
                'Selected',
                'Handed',
                'Changed since start',
                'Last read',
                'Still to read',
            ],
            $records,
        );
    }

    private function printStatus(SkillStatus $status): void
    {
        $this->printGeneration($status->generation);

        if ($status->sessions === []) {
            $this->line('No session to show.');

            return;
        }

        $records = array_map(fn (HandedSkillsReport $handed) => [
            $handed->sessionId,
            $handed->generationId ?? 'none',
            self::skillKeysText($handed->skillKeys),
        ], $status->sessions);

        $this->table(
            ['Session', 'Generation', 'Handed skills'],
            $records,
        );
    }

    private function printGeneration(GenerationReport|null $generation): void
    {
        if ($generation === null) {
            $this->line('No generation yet: run php artisan skill:refresh.');

            return;
        }

        $error = $generation->error === null ? '' : ": {$generation->error}";
        $this->line("Generation {$generation->generationId} is {$generation->status->value}{$error}");
        $this->line("Catalogue digest: {$generation->catalogueDigest}");
    }

    private function status(string|null $session, AuthenticatedSkillStatusResolver $authenticatedStatus): SkillStatus
    {
        if (! is_string($session)) {
            return $authenticatedStatus->resolve();
        }

        return SessionSkillStatusResolver::forSession($session)->resolve();
    }

    /**
     * @return list<SessionSkillStatus>
     */
    private function skills(string|null $session): array
    {
        if (! is_string($session)) {
            return [];
        }

        return SessionSkillsResolver::forSession($session)->resolve();
    }

    private static function digestText(string|null $digest): string
    {
        if ($digest === null) {
            return 'not generated';
        }

        return substr($digest, 0, 12);
    }

    /**
     * @param  list<string>  $keys
     */
    private static function skillKeysText(array $keys): string
    {
        if ($keys === []) {
            return 'none';
        }

        return implode(', ', $keys);
    }
}
