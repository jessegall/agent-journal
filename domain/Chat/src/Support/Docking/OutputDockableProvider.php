<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxResource;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\IdList;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Dtos\DockedOutput;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Support\Cards\ComposedCard;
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

    public function __construct(

        // ----------[ Resolvers ]----------

    ) {}

    public function requireReadable(DockDefinition $definition, InboxResource $inbox, string $id): Dockable
    {
        return $this->outputs($id)[$id] ?? throw DockSourceUnavailable::of($definition->type, $id);
    }

    public function cardsFor(
        DockDefinition $definition,
        Inbox $inbox,
        CardContext $context,
        array|string ...$ids,
    ): array {
        $flatIds = IdList::flatten($ids);

        $cards = [];

        foreach ($this->outputs($flatIds) as $output) {
            $cards[] = new ComposedCard($output->identifyFor($definition), $output->composeDockCard($context));
        }

        return $cards;
    }

    /**
     * @param  string|list<string>  ...$ids
     * @return array<string, DockedOutput>
     */
    private function outputs(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $keys = array_filter(array_map(self::parsed(...), $flatIds), fn (Option $key) => $key->isDefined());
        $runIds = array_values(array_unique(array_map(fn (Option $key) => $key->get()[0], $keys)));

        $runs = ProcessRunResolver::collection($runIds)->withAllSegments()->ignoringMissing()->resolve()->keyBy('id');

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

            $outputs[$flatIds[$id]] = $this->docked($run, $attempt, $stream);
        }

        return $outputs;
    }

    private function docked(ProcessRun $run, SegmentRun $attempt, OutputStream $stream): DockedOutput
    {
        return new DockedOutput($run->id, $attempt->syntax_node, $stream, $attempt->attempt);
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

        if (self::hasInvalidOutputReference($pieces)) {
            return None::create();
        }

        $stream = OutputStream::tryFrom($pieces[2]);

        if ($stream === null) {
            return None::create();
        }

        return Some::create([$pieces[0], (int) $pieces[1], $stream]);
    }

    /** @param  array<array-key, mixed>  $pieces */
    private static function hasInvalidOutputReference(array $pieces): bool
    {
        return count($pieces) !== 3 || ! ctype_digit($pieces[1]);
    }
}
