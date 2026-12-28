<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Resolvers;

use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\EditorDetailData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Instructions\Commands\MoveUserInstruction\MoveUserInstructionCommand;
use Domain\Instructions\Enums\InstructionStatus;
use Domain\Instructions\Http\Requests\InstructionRequest;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Support\AudienceDetailBuilder;
use Override;

/**
 * Whether agents read the instruction the address names, what it comes after and whom it is for; where a proposal stands.
 *
 * @implements PageResolver<list<EditorDetailData>>
 */
final readonly class InstructionDetailsResolver implements PageResolver
{
    /**
     * The choice to stand before every other instruction.
     */
    private const string FIRST = '0';

    public function __construct(private InstructionRequest $request, private AudienceDetailBuilder $audience) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $instruction = $this->request->record();

        if ($instruction->status->isNot(InstructionStatus::Active)) {
            return self::proposalOf($instruction);
        }

        $quiet = ReaderActionAddress::QUIET;
        $moveHref = ReaderActionAddress::of(MoveUserInstructionCommand::class, $instruction->id, $quiet);

        return [
            EditorDetailData::switch('enabled', __('instructions.editor.enabled'), $instruction->is_enabled),
            self::positionOf($instruction)->savedAt($moveHref),
            ...$this->audience->of($instruction->instructionKey()),
        ];
    }

    /**
     * Where a proposal stands, and which instruction it changes when it changes one.
     *
     * @param  UserInstruction  $instruction
     * @return list<EditorDetailData>
     */
    private static function proposalOf(UserInstruction $instruction): array
    {
        $details = [EditorDetailData::fact('status', __('instructions.editor.status'), $instruction->status->label())];

        foreach (Option::fromValue($instruction->changedInstruction) as $changed) {
            $line = __('instructions.list_item.number', ['number' => $changed->number]);

            $details[] = EditorDetailData::fact('change', __('instructions.editor.change'), $line);
        }

        return $details;
    }

    /**
     * The choice of the instruction this one is read after: the ones built in, or another one you wrote.
     */
    private static function positionOf(UserInstruction $instruction): EditorDetailData
    {
        $previous = self::FIRST;
        $choices = [self::FIRST => __('instructions.editor.built_in')];

        $others = UserInstruction::offeredQuery()->withTitleOnly()->inReadingOrder()->whereKeyNot($instruction->id);

        foreach ($others->get() as $other) {
            $choices[$other->id] = $other->shownTitle();

            if ($other->position < $instruction->position) {
                $previous = $other->id;
            }
        }

        return EditorDetailData::choice('previousId', __('instructions.editor.previous'), $previous, $choices);
    }
}
