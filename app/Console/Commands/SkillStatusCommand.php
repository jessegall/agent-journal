<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\Exceptions\ConsoleOwnerMissing;
use App\Skills\Data\GenerationReport;
use App\Skills\Data\HandedSkillsReport;
use App\Skills\Data\SessionSkillStatus;
use App\Skills\Data\SkillStatus;
use App\Skills\Exceptions\SkillSessionHidden;
use App\Skills\Repositories\Support\SessionSkillStatusReader;
use App\Skills\SkillAuthoringService;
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

    public function handle(SkillAuthoringService $authoring, SessionSkillStatusReader $statuses): int
    {
        try {
            return $authoring->within(fn () => $this->printStatusOf($statuses));
        } catch (ConsoleOwnerMissing $refusal) {
            $this->error($refusal->getMessage());

            return self::FAILURE;
        }
    }

    private function printStatusOf(SessionSkillStatusReader $statuses): int
    {
        $resolver = $statuses;
        $session = $this->option('session');

        try {
            $status = is_string($session) ? $resolver->statusOfSession($session) : $resolver->status();
            $skills = is_string($session) ? $resolver->skillsOfSession($session) : [];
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

        $rows = array_map(fn (SessionSkillStatus $skill) => [
            $skill->key,
            $skill->storedRevision === null ? 'shipped' : (string) $skill->storedRevision,
            $skill->generatedDigest === null ? 'not generated' : substr($skill->generatedDigest, 0, 12),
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
            $rows,
        );
    }

    private function printStatus(SkillStatus $status): void
    {
        $this->printGeneration($status->generation);

        if ($status->sessions === []) {
            $this->line('No session to show.');

            return;
        }

        $rows = array_map(fn (HandedSkillsReport $handed) => [
            $handed->sessionId,
            $handed->generationId ?? 'none',
            $handed->skillKeys === [] ? 'none' : implode(', ', $handed->skillKeys),
        ], $status->sessions);

        $this->table(
            ['Session', 'Generation', 'Handed skills'],
            $rows,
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
}
