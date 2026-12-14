<?php

declare(strict_types=1);

namespace Domain\Projects\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\InstructionPreviewData;
use App\Http\Data\InstructionPreviewPieceData;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\InstructionPreviewExtension;
use Domain\Projects\Commands\WriteProjectInstructions\WriteProjectInstructionsCommand;
use Domain\Projects\Models\ProjectCheckout;
use Override;

/**
 * Edit on each of the project's own instruction files in an agent's preview: a form with the real file's text that
 * writes it back in the agent's folder, refused when the file changed in between.
 */
final readonly class ProjectInstructionsPreviewExtension implements InstructionPreviewExtension
{
    private const string DIALOG = 'projects.instructions.';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(InstructionPreviewData $preview, Actor $agent): InstructionPreviewData
    {
        $checkout = ProjectCheckout::query()->activeOf($agent->getKey())->option();
        $edited = $preview;

        foreach ($checkout as $active) {
            foreach ($preview->pieces as $piece) {
                $edited = self::withEditOf($edited, $piece, $active);
            }
        }

        return $edited;
    }

    /**
     * The preview with Edit on the piece when it is a file of the project.
     */
    private static function withEditOf(
        InstructionPreviewData $preview,
        InstructionPreviewPieceData $piece,
        ProjectCheckout $checkout,
    ): InstructionPreviewData {
        if (! $piece->isProjectFile) {
            return $preview;
        }

        $dialog = self::DIALOG.$piece->key;
        $action = PageActionData::dialog(__('projects.instructions_preview.edit'), $dialog);

        $form = self::formOf($piece, $checkout, $dialog);

        return $preview->withPieceForm($piece->key, $action, $form);
    }

    /**
     * The form with the file's text that writes it back, with the hash of the text it was opened with.
     */
    private static function formOf(
        InstructionPreviewPieceData $piece,
        ProjectCheckout $checkout,
        string $dialog,
    ): CreationFormData {
        $url = ReaderActionAddress::of(WriteProjectInstructionsCommand::class, $checkout->project_id, [
            'agent' => $checkout->actor_id,
            'path' => $piece->key,
            'seenHash' => hash('sha256', $piece->text),
            'notice' => __('projects.instructions_preview.saved'),
        ]);

        $title = __('projects.instructions_preview.title', ['path' => $piece->key]);
        $field = CreationFieldData::markdown('text', $piece->key, '', $piece->text);

        return CreationFormData::of($dialog, $title, [$field], __('projects.instructions_preview.save'), $url);
    }
}
