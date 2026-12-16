<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Core\Inboxes\Models\Upload;

/**
 * A file's actions in its tile's menu and on its preview, built from the model.
 */
final class FileActionsData extends RecordActionsData
{
    /**
     * Download while its copy is stored and opening the chat it was given in as its leading actions, then moving it to the
     * shared folder while it is not there yet, and Delete last.
     */
    public static function fromUpload(Upload $upload): self
    {
        $chatHref = route('chats.show', $upload->inbox_id);
        $chat = PageActionData::visit(__('chat.file_actions.open_chat'), $chatHref);
        $actions = self::of(self::sharingOf($upload))->withDeleteAction(self::deleteOf($upload));

        if (! $upload->isStored()) {
            return $actions->withPrimaryAction($chat);
        }

        $downloadHref = route('chats.uploads.show', [$upload->inbox_id, $upload->id]);
        $download = PageActionData::download(__('chat.file_actions.download'), $downloadHref);

        return $actions->withPrimaryAction($download)->withPrimaryAction($chat);
    }

    /**
     * Delete, after asking, as the file and its stored copy cannot be brought back.
     */
    private static function deleteOf(Upload $upload): PageActionData
    {
        $href = route('chats.uploads.delete', [$upload->inbox_id, $upload->id]);
        $delete = PageActionData::post(__('core.page_action.delete'), $href, ['results', 'reader']);

        return $delete->withConfirm(__('chat.file_actions.delete_confirm'));
    }

    /**
     * Move to shared, while the file is not shared yet.
     *
     * @param  Upload  $upload
     * @return list<PageActionData>
     */
    private static function sharingOf(Upload $upload): array
    {
        if ($upload->isShared()) {
            return [];
        }

        $href = route('chats.uploads.share', [$upload->inbox_id, $upload->id]);

        return [
            PageActionData::post(__('chat.file_actions.move_to_shared'), $href, ['results', 'reader']),
        ];
    }
}
