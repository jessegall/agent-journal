<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Designs and reports your agents make, to look at in your journal.',
    'domain.title' => 'Artifacts',

    // ----------[ Refused ]----------

    'refused.call_too_large' => 'One call takes :limit bytes of text. Publish the files in more than one call.',
    'refused.changed_meanwhile' => ':name published version :version first and changed :files. Read it and publish on that version.',
    'refused.expired' => ':path waited too long to be published. Publish it again.',
    'refused.file_missing' => 'The version has no file :path.',
    'refused.file_too_large' => ':path is larger than the :limit bytes a file may hold. It was stopped after :written bytes.',
    'refused.font' => ':path is not a WOFF2 font. Fonts go in as WOFF2 only.',
    'refused.name' => ':path is no name of an artifact. Use artifact.json, style.css, screens/, parts/, data/ or fonts/.',
    'refused.old_words' => 'The old words stand :count times in :path, and must stand there exactly once.',
    'refused.one_content' => ':path takes exactly one of text, edits and upload.',
    'refused.picture' => ':path is a picture, which an artifact does not take yet. Draw it as SVG in the screen.',
    'refused.room_full' => 'The :megabytes MB for artifacts are full. Ask your user to delete artifacts or to give them more room in Settings.',
    'refused.too_many_files' => 'A version holds :limit files at most.',
    'refused.too_many_screens' => 'A version holds :limit screens at most.',
    'refused.twice' => ':path is named twice. Name each file once.',
    'refused.upload_missing' => 'The upload for :path is not there for you. Take one of a chat you can read.',
    'refused.version_missing' => 'The artifact has no version :version.',
    'refused.version_too_large' => 'A version holds :limit bytes at most.',

    // ----------[ Settings ]----------

    'settings.description.room' => 'How much disk the files of all artifacts may take.',
    'settings.description.versions' => 'Older versions beyond this number go. The newest of each artifact stays.',
    'settings.label.room' => 'Room for artifacts',
    'settings.label.versions' => 'Versions kept',
    'settings.unit.megabytes' => 'MB',
    'settings.unit.versions' => 'versions',

    // ----------[ Version ]----------

    'version.brought_back' => 'Brought back version :version',
];
