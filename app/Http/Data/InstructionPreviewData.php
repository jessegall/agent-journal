<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Instructions\Dtos\Instruction;
use Illuminate\Support\Number;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Exactly what one agent reads, in reading order: the agents to choose from, whose access it is shown with, each piece
 * with its source and size, the whole size, and which pieces to shorten when the program reads less.
 */
#[TypeScript]
final class InstructionPreviewData extends JournalData
{
    /**
     * The name a page's action opens the preview by.
     */
    public const string DIALOG = 'instructions.preview';

    private const string DIALOG_COMPONENT = 'components/instructions/InstructionPreviewDialog';

    /**
     * @param  list<CreationOptionData>  $agents
     * @param  Option<string>  $agentId  the agent shown; none when there is no agent
     * @param  string  $access
     * @param  list<InstructionPreviewPieceData>  $pieces
     * @param  string  $size
     * @param  Option<string>  $tooLongNote
     * @param  list<CreationFormData>  $forms  the forms the pieces' actions open
     * @param  list<string>  $notes  what a domain says about what the agent reads, above the pieces
     */
    public function __construct(
        #[DataCollectionOf(CreationOptionData::class)]
        public readonly array $agents,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $agentId,
        public readonly string $access,
        #[DataCollectionOf(InstructionPreviewPieceData::class)]
        public readonly array $pieces,
        public readonly string $size,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $tooLongNote,
        #[DataCollectionOf(CreationFormData::class)]
        public readonly array $forms = [],
        public readonly array $notes = [],
    ) {}

    /**
     * The action that opens the preview.
     */
    public static function openAction(): PageActionData
    {
        return PageActionData::dialog(__('core.instructions.preview.open'), self::DIALOG);
    }

    /**
     * The same preview with an action on the piece of the key and the form it opens.
     */
    public function withPieceForm(string $key, PageActionData $action, CreationFormData $form): self
    {
        $pieces = [];

        foreach ($this->pieces as $piece) {
            $isEdited = $piece->key === $key;

            if ($isEdited) {
                $pieces[] = $piece->withAction($action);

                continue;
            }

            $pieces[] = $piece;
        }

        return clone ($this, ['pieces' => $pieces, 'forms' => [...$this->forms, $form]]);
    }

    /**
     * The same preview with a line above its pieces.
     */
    public function withNote(string $note): self
    {
        return clone ($this, ['notes' => [...$this->notes, $note]]);
    }

    /**
     * The dialog that shows the preview with a choice of the agent.
     */
    public static function pageDialog(): PageDialogData
    {
        return PageDialogData::ofCoreComponent(self::DIALOG, self::DIALOG_COMPONENT);
    }

    /**
     * The preview of the pieces with how long they are together, and what it says above them.
     *
     * @param  string  $access
     * @param  list<Instruction>  $pieces
     * @return self
     */
    public static function ofPieces(string $access, array $pieces): self
    {
        $bytes = Instruction::bytesOf($pieces);

        return self::from([
            'agents' => [],
            'agentId' => None::create(),
            'access' => $access,
            'pieces' => InstructionPreviewPieceData::collect($pieces),
            'size' => Number::fileSize($bytes),
            'tooLongNote' => None::create(),
        ]);
    }

    /**
     * The same preview as what the agent reads, among the agents to choose from.
     *
     * @param  string  $agentId
     * @param  list<CreationOptionData>  $agents
     * @param  Option<string>  $tooLongNote
     * @return self
     */
    public function withAgent(string $agentId, array $agents, Option $tooLongNote): self
    {
        return clone ($this, ['agentId' => new Some($agentId), 'agents' => $agents, 'tooLongNote' => $tooLongNote]);
    }

    /**
     * The preview when there is no agent to show.
     */
    public static function withoutAgent(): self
    {
        return self::ofPieces(__('core.instructions.preview.no_agent'), []);
    }
}
