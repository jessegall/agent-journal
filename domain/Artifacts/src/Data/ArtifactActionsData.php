<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Artifacts\Commands\DeleteArtifact\DeleteArtifactCommand;
use Domain\Artifacts\Commands\RenameArtifact\RenameArtifactCommand;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * An artifact's actions in the menu of its row and of its pages.
 */
final class ArtifactActionsData extends RecordActionsData
{
    /**
     * Opening its page, renaming it, saving its source, and deleting it last, each as far as whoever acts may do it.
     */
    public static function fromArtifact(Artifact $artifact): RecordActionsData
    {
        $page = PageActionData::ownPage(__('artifacts.actions.open_page'), route('artifacts.show', $artifact->id));
        $actions = self::of([])->withAction($page->withIcon(Icon::OpenOutside));

        if (self::allows(Authorize::Update, $artifact)) {
            $form = self::renameFormOf($artifact);
            $actions = $actions->withForm(__('artifacts.actions.rename'), $form, new Some(Icon::Edit));
        }

        if ($artifact->version > 0) {
            $source = route('artifacts.download', [$artifact->id, $artifact->version]);

            $actions = $actions->withAction(PageActionData::download(__('artifacts.actions.download'), $source));
        }

        if (self::allows(Authorize::Delete, $artifact)) {
            return $actions->withDeleteAction(self::deletionOf($artifact));
        }

        return $actions;
    }

    /**
     * Whether whoever acts now may do that to the artifact.
     */
    private static function allows(Authorize $ability, Artifact $artifact): bool
    {
        $container = Container::getInstance();
        $gate = $container->make(Gate::class);
        $actor = $container->make(CurrentActor::class)->actor();

        return $gate->forUser($actor)->allows($ability, $artifact);
    }

    /**
     * The dialog that renames the artifact.
     */
    private static function renameFormOf(Artifact $artifact): CreationFormData
    {
        return CreationFormData::of(
            DialogReferenceData::to(RenameArtifactCommand::class),
            __('artifacts.actions.rename'),
            [
                CreationFieldData::text('title', __('artifacts.fields.title'), new None(), new Some($artifact->title)),
                CreationFieldData::text(
                    'summary',
                    __('artifacts.fields.summary'),
                    new None(),
                    Option::fromValue($artifact->summary->getOrElse(null)),
                ),
            ],
            __('core.frontend.words.save'),
            ReaderActionAddress::of(RenameArtifactCommand::class, $artifact->id),
        );
    }

    /**
     * Deleting the artifact, which its title confirms.
     */
    private static function deletionOf(Artifact $artifact): PageActionData
    {
        $delete = PageActionData::deleteThrough(
            DeleteArtifactCommand::class,
            $artifact->id,
            __('artifacts.actions.delete_question'),
            __('artifacts.actions.deleted'),
        );

        return $delete->named(__('artifacts.actions.delete'))
            ->withIcon(Icon::Delete)
            ->withConfirmLine($artifact->title)
            ->withConfirmLabel(__('core.frontend.words.delete'));
    }
}
