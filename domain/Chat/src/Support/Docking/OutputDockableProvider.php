<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Processes\Enums\OutputStream;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Projects\Dtos\ProjectOwner;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Dtos\DockedOutput;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\Cards\ComposedCard;
use Domain\Chat\Support\Cards\ConsoleOutput;
use Domain\Chat\Support\RunTails;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads docked output through the actor-scoped run query alone, so another actor's output is not found and gives no
 * bytes. Each key names a run, a segment and a stream; the latest attempt of the segment is read, and nothing is recorded
 * as evidence read.
 */
final readonly class OutputDockableProvider implements DockableProvider
{
    /**
     * The type docked output goes under.
     */
    public const string DOCK_TYPE = 'process.output';

    public function __construct(private RunTails $tails) {}

    public function requireReadable(DockDefinition $definition, string $id): Dockable
    {
        return $this->outputs([$id])[$id] ?? throw DockSourceUnavailable::of($definition->type, $id);
    }

    /**
     * The project of the run the output is of.
     */
    public function ownerOf(DockDefinition $definition, string $id): ProjectOwner
    {
        $runId = self::parsed($id)->getOrThrow(DockSourceUnavailable::of($definition->type, $id))[0];

        $processRun = ProcessRun::query()
            ->whereKey($runId)
            ->firstOr(DockSourceUnavailable::throwing()->of($definition->type, $id));

        return $processRun->projectOwner();
    }

    public function cardsFor(DockDefinition $definition, array $ids, CardContext $context): array
    {
        $cards = [];

        foreach ($this->outputs($ids) as $output) {
            $cards[] = new ComposedCard($output->identifyFor($definition), $output->composeDockCard($context));
        }

        return $cards;
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, DockedOutput>
     */
    private function outputs(array $ids): array
    {
        $keys = array_filter(array_map(self::parsed(...), $ids), fn (Option $key) => $key->isDefined());
        $runIds = array_values(array_unique(array_map(fn (Option $key) => $key->get()[0], $keys)));

        $runs = ProcessRun::query()
            ->withAllSegments()
            ->whereKey($runIds)
            ->get()
            ->keyBy('id');

        $outputs = [];

        foreach ($keys as $id => $key) {
            [$runId, $segment, $stream] = $key->get();
            $run = $runs->get($runId);

            if ($run === null) {
                continue;
            }

            $attempt = self::latestAttempt($run->segments, $segment);

            if ($attempt === null) {
                continue;
            }

            $outputs[$ids[$id]] = $this->docked($run, $attempt, $stream);
        }

        return $outputs;
    }

    private function docked(ProcessRun $run, SegmentRun $attempt, OutputStream $stream): DockedOutput
    {
        $printed = $this->tails->ofStream($run, $attempt, $stream, ConsoleOutput::LINE_LIMIT);

        return new DockedOutput($run->id, $attempt->syntax_node, $stream, $attempt->attempt, $printed);
    }

    /**
     * @param  Collection<int, SegmentRun>  $segments
     */
    private static function latestAttempt(Collection $segments, int $segment): SegmentRun|null
    {
        return $segments->where('syntax_node', $segment)->sortByDesc('attempt')->first();
    }

    /**
     * The run, segment and stream a key names, or none for a key no output has.
     *
     * @return Option<array{0: string, 1: int, 2: OutputStream}>
     */
    private static function parsed(string $id): Option
    {
        $pieces = explode(':', $id);

        if (count($pieces) !== 3 || ! ctype_digit($pieces[1])) {
            return None::create();
        }

        $stream = OutputStream::tryFrom($pieces[2]);

        if ($stream === null) {
            return None::create();
        }

        return Some::create([$pieces[0], (int) $pieces[1], $stream]);
    }
}
