<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\Models\RoutineRun;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

final readonly class RoutineUndo
{
    public function __construct(private ActionDispatcher $actions) {}

    public function finish(RoutineRun $run): void
    {
        $before = $run->next_sequence;
        $canFinish = true;

        do {
            $filter = new UndoSelection($run->id, $before);
            $found = $this->select($filter);

            if ($found->isEmpty()) {
                break;
            }

            $entry = $found->get();
            $before = $entry->completion_sequence ?? $before;
            $finished = $this->undo($entry);
            $canFinish = $canFinish && $finished;
        } while (true);

        if ($canFinish) {
            $run->finishUndo();
        }
    }

    private function undo(RoutineEntry $entry): bool
    {
        $inverse = $entry->inverse();

        if ($inverse === null) {
            return false;
        }

        try {
            return $this->actions->undo($entry, $inverse);
        } catch (RoutineActionFailed) {
            $entry->deferInverse();

            return false;
        }
    }

    /**
     * @return Option<RoutineEntry>
     */
    private function select(UndoSelection $filter): Option
    {
        $context = ResolverContext::of(['undo' => $filter]);
        $reader = ResolverFactory::build(ReadRoutineInverse::class, $context);

        return $reader->read();
    }
}
