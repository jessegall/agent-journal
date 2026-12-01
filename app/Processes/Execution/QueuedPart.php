<?php

declare(strict_types=1);

namespace App\Processes\Execution;

use App\CommandRules\Enums\RedirectType;
use App\Processes\Contracts\SpawnablePart;
use App\Processes\Exceptions\SupervisorRefused;
use App\Processes\Values\PartKey;
use App\Processes\Values\PlanRedirect;
use App\Processes\Values\PlanStep;
use App\Processes\Values\PlanWord;
use App\Values\ExecutionContext;

/**
 * A part of a run that is queued and not yet run: its step, its key, the context it runs in, the outputs of its
 * substitutions and where its standard input comes from; it knows the words, files and variables it starts with.
 */
final readonly class QueuedPart implements SpawnablePart
{
    /**
     * Variables a part never inherits: the journal's start token and the run's event key.
     */
    private const array SECRET_VARIABLES = [
        'JOURNAL_START_TOKEN',
        'JOURNAL_EVENT_KEY',
    ];

    public const array NO_INPUT = [
        'file',
        '/dev/null',
        'r',
    ];

    /**
     * @param  array<int, string>  $substitutionOutputs
     * @param  array<int, string>  $input
     */
    public function __construct(
        public PlanStep $step,
        public PartKey $part,
        public ExecutionContext $context,
        public RunState $state,
        public array $substitutionOutputs,
        public array $input,
    ) {}

    public function nextSpawnable(): self
    {
        return $this;
    }

    public function spawned(SpawnedPart $part): SpawnedPart
    {
        return $part;
    }

    public function refused(string $reason): SpawnRefused
    {
        return new SpawnRefused($this, $reason);
    }

    /**
     * Why the part's admission went stale while the run was going (a rule it needs was retired), or nothing while
     * the admission holds.
     */
    public function staleReason(): string
    {
        return $this->state->events->staleReason($this->part);
    }

    public function isStale(): bool
    {
        return $this->staleReason() !== '';
    }

    /**
     * Records that the part is skipped, as its admission went stale.
     */
    public function skipAsStale(): void
    {
        $this->state->events->skipped($this->part, $this->staleReason());
    }

    /**
     * Records that the part started inside the supervisor itself, on this host.
     */
    public function startInside(string $host): void
    {
        $this->state->events->startedInside($this->part, $host);
    }

    /**
     * @return list<string>
     */
    public function argv(): array
    {
        return array_map($this->text(...), $this->step->argv);
    }

    /**
     * The part's descriptors: its input, its output and errors as pipes, and each redirect in their place.
     *
     * @return array<int, array<int, string|int>>
     */
    public function descriptors(): array
    {
        $descriptors = [
            0 => $this->input,
            1 => [
                'pipe',
                'w',
            ],
            2 => [
                'pipe',
                'w',
            ],
        ];

        foreach ($this->step->redirects as $redirect) {
            $descriptors[$redirect->descriptor] = $this->descriptor($redirect);
        }

        return $descriptors;
    }

    /**
     * The part's descriptors as a part in a container takes them: its file redirects left to the container, so here
     * each is a plain pipe, while a descriptor that duplicates another stays as it is.
     *
     * @return array<int, array<int, string|int>>
     */
    public function containedDescriptors(): array
    {
        $descriptors = $this->descriptors();

        foreach ($this->fileRedirects() as $redirect) {
            $descriptors[$redirect->descriptor] = $redirect->descriptor === 0 ? [
                'pipe',
                'r',
            ] : [
                'pipe',
                'w',
            ];
        }

        return $descriptors;
    }

    /**
     * Each file redirect as the container's executor opens it: descriptor, mode and path, as exec-part takes it.
     *
     * @return list<string>
     */
    public function containedRedirects(): array
    {
        return array_map(fn (PlanRedirect $redirect) => implode(':', [
            $redirect->descriptor,
            match ($redirect->type) {
                RedirectType::Input => 'read',
                RedirectType::Append => 'append',
                default => 'write',
            },
            $this->pathOf($redirect),
        ]), $this->fileRedirects());
    }

    /**
     * @return list<PlanRedirect>
     */
    private function fileRedirects(): array
    {
        return array_values(array_filter(
            $this->step->redirects,
            fn (PlanRedirect $redirect) => in_array(
                $redirect->type,
                [RedirectType::Output, RedirectType::Clobber, RedirectType::Append, RedirectType::Input],
                true,
            ),
        ));
    }

    private function pathOf(PlanRedirect $redirect): string
    {
        $target = $this->text($redirect->target);

        if (str_starts_with($target, '/')) {
            return $target;
        }

        return rtrim($this->context->workingFolder, '/').'/'.$target;
    }

    /**
     * The variables the part starts with: the context's, then its own assignments, never a secret one.
     *
     * @return array<string, string>
     */
    public function environment(): array
    {
        $assigned = array_map($this->text(...), $this->step->assignments);

        return array_diff_key([...$this->context->environment, ...$assigned], array_flip(self::SECRET_VARIABLES));
    }

    private function text(PlanWord $word): string
    {
        return $word->textWith($this->substitutionOutputs);
    }

    /**
     * @return array<int, string|int>
     */
    private function descriptor(PlanRedirect $redirect): array
    {
        $target = $this->text($redirect->target);
        $path = $this->pathOf($redirect);

        return match ($redirect->type) {
            RedirectType::Output, RedirectType::Clobber => [
                'file',
                $path,
                'w',
            ],
            RedirectType::Append => [
                'file',
                $path,
                'a',
            ],
            RedirectType::Input => [
                'file',
                $path,
                'r',
            ],
            RedirectType::DuplicateOutput => [
                'redirect',
                (int) $target,
            ],
            default => throw SupervisorRefused::unsupportedRedirect($redirect->type->value),
        };
    }
}
