<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.delete_line' => '{1} Removes the tag from :count record. The record is kept.|[0,*] Removes the tag from :count records. The records are kept.',
    'actions.delete_question' => 'Delete “:name”?',
    'actions.deleted' => '“:name” deleted',
    'actions.join' => 'Merge',
    'actions.rename' => 'Rename',

    // ----------[ Domain ]----------

    'domain.description' => 'Tag tasks, plans, notes and documents to find everything on one subject.',
    'domain.title' => 'Tags',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Open a task or document and choose + Tag',
    'empty_notice.title' => 'No tags yet',

    // ----------[ Filter ]----------

    'filter.all' => 'All tags',
    'filter.once' => 'Used once',
    'filter.search' => 'Find a tag',
    'filter.title' => 'Tag',

    // ----------[ Frontend ]----------

    'frontend.join.confirm' => 'Merge “:name” into “:into”?',
    'frontend.join.goes' => 'Deleted',
    'frontend.join.join' => 'Merge',
    'frontend.join.moves' => 'Moved',
    'frontend.join.next' => 'Next',
    'frontend.join.no_undo' => 'This can’t be undone.',
    'frontend.join.none' => 'No other tags',
    'frontend.join.records' => '{1} :count item|[0,*] :count items',
    'frontend.join.search' => 'Find a tag',
    'frontend.join.stays' => 'Kept',
    'frontend.line.add' => 'Tag',
    'frontend.line.add_label' => 'Add tag',
    'frontend.picker.close_to' => 'Similar to “:words”',
    'frontend.picker.create' => 'Create “:words”',
    'frontend.picker.none' => 'No tags yet',
    'frontend.picker.search' => 'Find or create a tag',
    'frontend.picker.title' => 'Tags',
    'frontend.reader.nothing' => 'No items with this tag',
    'frontend.rename.join' => 'Merge',
    'frontend.rename.name' => 'Name',
    'frontend.rename.rename' => 'Rename',
    'frontend.rename.taken' => '“:name” already exists',

    // ----------[ Join Dialog ]----------

    'join_dialog.joined' => 'Merged “:name” into “:into”',
    'join_dialog.title' => 'Merge “:name” into',

    // ----------[ Landing ]----------

    'landing.records' => '{1} :count item|[0,*] :count items',
    'landing.tags' => '{1} :count tag|[0,*] :count tags',
    'landing.used_last' => 'Recently used',

    // ----------[ Mcp ]----------

    'mcp.tools.add.description' => 'Puts tags on up to 100 records in one call, and makes a tag that does not exist yet. It gives the tags, and names the new ones. A tag never says who does the work.',
    'mcp.tools.add.done' => 'Adds tags',
    'mcp.tools.add.is_new.description' => 'True when a name close to that of a tag, such as updates beside update, is meant as another subject.',
    'mcp.tools.add.names.description' => 'The tags by their names, 10 at most. Capitals, spaces and hyphens do not matter. Use a tag that exists: tags_index lists them.',
    'mcp.tools.add.records.description' => 'The tasks, plans, documents and notes that get them, each written type:id, such as task:01J....',
    'mcp.tools.index.description' => 'Lists the tags a page at a time, the most used first, with how many records you find with each.',
    'mcp.tools.read.description' => 'Gives what a tag gathers: how many records of each sort have it, and the 20 newest of each with title and state. For a word that is no tag it names the tags that look like it.',
    'mcp.tools.read.done' => 'Reads a tag',
    'mcp.tools.read.page.description' => 'The page to give, from 1, with 20 records of each sort.',
    'mcp.tools.read.tag.description' => 'The tag by its name, such as security.',
    'mcp.tools.read.type.description' => 'Only the records of this type, such as task or document.',
    'mcp.tools.remove.description' => 'Takes tags off records. The records stay.',
    'mcp.tools.remove.done' => 'Takes off tags',
    'mcp.tools.remove.names.description' => 'The tags by their names.',
    'mcp.tools.remove.records.description' => 'The records that lose them, each written type:id.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Tags',
    'navigation.words' => 'labels, subjects',

    // ----------[ Overview ]----------

    'overview.heading' => 'Tags',
    'overview.left_out' => '{1} One more tag: find it with `tags_index`.|[2,*] :count more tags: find them with `tags_index`.',
    'overview.line' => 'Tags in use, with how many records each has: :tags. Read one with `tags_read`.',

    // ----------[ Reader ]----------

    'reader.all' => 'All :count in :list',
    'reader.meta' => 'Tag',

    // ----------[ Refused ]----------

    'refused.close_to' => '{1} The tag “:name” exists, on :count record.|[0,*] The tag “:name” exists, on :count records.',
    'refused.full' => 'A record has at most :limit tags. Remove one first.',
    'refused.gone' => 'This tag was deleted.',
    'refused.record_gone' => 'This item was deleted.',
    'refused.taken' => '“:name” already exists',
    'refused.takes_none' => 'You can\'t tag this. You can tag: :types.',
    'refused.unknown' => 'Tag “:name” not found.',
    'refused.without_word' => 'Enter at least one letter or number.',

    // ----------[ Rename Dialog ]----------

    'rename_dialog.title' => 'Rename tag',

    // ----------[ Search ]----------

    'search.tag' => 'Tag',

    // ----------[ Title ]----------

    'title' => 'Tags',
];
