<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\CallClassifiers;

use App\Engine\Shell\Classifying\Contracts\CallClassifier;
use App\Engine\Shell\Classifying\Dto\SegmentClassification;
use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Classifying\Enums\ReadOnlyProof;
use App\Engine\Shell\Classifying\Enums\UnresolvedReason;
use App\Engine\Shell\Classifying\ProgramCall;
use App\Engine\Shell\Parsing\Dto\Argument;
use Override;

/**
 * Reads find: it reads the folders it walks, -delete deletes, the -fprint options write, and each -exec, -execdir,
 * -ok or -okdir runs a command up to its ; or +.
 */
final readonly class FindCallClassifier implements CallClassifier
{
    /**
     * The command starts.
     */
    private const array COMMAND_STARTS = ['-exec', '-execdir', '-ok', '-okdir'];

    /**
     * The command ends.
     */
    private const array COMMAND_ENDS = [';', '+'];

    /**
     * The writing options.
     */
    private const array WRITING_OPTIONS = ['-fprint', '-fprint0', '-fprintf', '-fls'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classifies(ProgramCall $call): bool
    {
        return $call->program === 'find';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function classify(ProgramCall $call): SegmentClassification
    {
        return $this->walk($call);
    }

    /**
     * Walks find's arguments, gathering what its own options do and what the commands it runs do.
     */
    private function walk(ProgramCall $call): SegmentClassification
    {
        $cursor = $call->cursor();
        $actions = [Action::Read];
        $commands = [];

        while (! $cursor->isAtEnd()) {
            if ($cursor->isAt(...self::COMMAND_STARTS)) {
                $command = $cursor->takeUntil(...self::COMMAND_ENDS)->filter(self::isNotEmpty(...));

                if ($command->isEmpty()) {
                    return $call->unknown(UnresolvedReason::UnknownWrapperOption);
                }

                $commands[] = $call->classifyCommand($command->get());
            } else {
                foreach ($cursor->text() as $text) {
                    array_push($actions, ...$this->actionsOf($text));
                }
            }

            $cursor->advance();
        }

        // An argument only known when the line runs may be -delete.
        $onlyReads = $cursor->isWrittenOut() ? ReadOnlyProof::WithListedOptions : ReadOnlyProof::Unproven;

        return SegmentClassification::known($call->program, $actions)
            ->withOnlyReads($onlyReads)
            ->withChildren($commands);
    }

    /**
     * The actions one of find's own arguments adds.
     *
     * @param  string  $text
     * @return list<Action>
     */
    private function actionsOf(string $text): array
    {
        if ($text === '-delete') {
            return [Action::Delete];
        }

        if (in_array($text, self::WRITING_OPTIONS, true)) {
            return [Action::Write];
        }

        return [];
    }

    /**
     * Whether a command holds at least its program.
     *
     * @param  list<Argument>  $command
     * @return bool
     */
    private static function isNotEmpty(array $command): bool
    {
        return $command !== [];
    }
}
