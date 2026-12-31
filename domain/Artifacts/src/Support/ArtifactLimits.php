<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

/**
 * How much one version and one call of an artifact may hold.
 */
final readonly class ArtifactLimits
{
    public const int FILE_LIMIT = 512;

    public const int SCREEN_LIMIT = 60;

    /**
     * The most previews and pages a design system shows.
     */
    public const int SYSTEM_SCREEN_LIMIT = 600;

    /**
     * The most screens a card previews in its strip.
     */
    public const int PREVIEW_LIMIT = self::SCREEN_LIMIT;

    /**
     * The most previews one read of a tab answers.
     */
    public const int PREVIEW_CARD_LIMIT = 20;

    public const int ZIP_BYTE_LIMIT = 20 * 1024 * 1024;

    public const int ZIP_ENTRY_LIMIT = 600;

    /**
     * The most faults a zip is told of at once.
     */
    public const int ZIP_FAULT_LIMIT = 10;

    public const int FILE_BYTE_LIMIT = 10 * 1024 * 1024;

    public const int VERSION_BYTE_LIMIT = 64 * 1024 * 1024;

    /**
     * The most bytes the stylesheet of a design system holds.
     */
    public const int BUNDLE_BYTE_LIMIT = 1024 * 1024;

    public const int CALL_BYTE_LIMIT = 5 * 1024 * 1024;

    /**
     * The most changes of words one file takes in one call.
     */
    public const int EDIT_LIMIT = 200;

    public const int INDEX_BYTE_LIMIT = 256 * 1024;

    public const int ROW_LIMIT = 200;

    /**
     * The most characters the note of a row holds.
     */
    public const int NOTE_LIMIT = 400;

    /**
     * The most versions the list of versions shows.
     */
    public const int VERSION_LIST_LIMIT = 100;

    /**
     * The most other artifacts one version links to.
     */
    public const int LINKED_ARTIFACT_LIMIT = 100;
}
