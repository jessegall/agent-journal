<?php

declare(strict_types=1);

namespace Domain\Instructions\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Publishing\Contracts\PublishedTextReader;
use Domain\Instructions\Models\UserInstruction;
use Illuminate\Support\Str;
use Override;

/**
 * The instructions of users in an agent's overview that its published text does not hold yet, such as one that was just
 * approved. So an agent follows each from its next look at the overview, whatever it runs on.
 */
final readonly class InstructionOverviewSection implements OverviewSection
{
    public function __construct(private InstructionComposer $composer, private PublishedTextReader $published) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('instructions.overview.heading');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        $given = $this->published->textOf($actor->actorId())->getOrElse('');

        $missing = array_filter(
            $this->composer->readingOrderFor($actor),
            static fn (Instruction $piece): bool => UserInstruction::isKey($piece->key)
                && ! Str::contains($given, trim($piece->text)),
        );

        return array_values(array_map(static fn (Instruction $piece): string => trim($piece->text), $missing));
    }
}
