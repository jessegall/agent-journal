<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this memory?',
    'actions.deleted' => 'Memory deleted',
    'actions.let_fade' => 'Make temporary',
    'actions.make_permanent' => 'Make permanent',

    // ----------[ Card ]----------

    'card.from_memory.label' => 'Memory :number',

    // ----------[ Chat Panel ]----------

    'chat_panel.empty_notice.text' => 'Memories of this chat’s agent',
    'chat_panel.empty_notice.title' => 'No memories yet',
    'chat_panel.label' => 'Memories',

    // ----------[ Domain ]----------

    'domain.description' => 'Agents save what they need to remember. You can read it and set how important it is.',
    'domain.title' => 'Memory',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Things agents need to remember',
    'empty_notice.title' => 'No memories yet',

    // ----------[ Filters ]----------

    'filters.list.label.active' => 'Active',
    'filters.list.label.all' => 'All',
    'filters.list.label.faded' => 'Expired',
    'filters.list.label.permanent' => 'Permanent',

    // ----------[ From Memory ]----------

    'from_memory.with_meta' => 'Memory :number',

    // ----------[ Frontend ]----------

    'frontend.faded_memories_mark.faded' => 'Faded',
    'frontend.faded_memories_mark.removed' => 'Removed',

    // ----------[ List Item ]----------

    'list_item.from_memory.line' => 'Memory :number · :standing',

    // ----------[ Mark ]----------

    'mark.count' => '{1} 1 memory|[2,*] :count memories',
    'mark.deleted' => 'Memory deleted',
    'mark.deleted_group' => ':count memories deleted',
    'mark.edited' => 'Memory edited',
    'mark.edited_group' => ':count memories edited',
    'mark.faded' => 'Memories faded',
    'mark.faded_and_removed_count' => '{1} 1 memory, :removed removed|[2,*] :lowered memories, :removed removed',
    'mark.faded_count' => '{1} 1 memory|[2,*] :lowered memories',
    'mark.faded_from' => 'Importance :from → :to',
    'mark.number' => 'Memory :number',
    'mark.permanent_number' => 'Memory :number · Permanent',
    'mark.removed_count' => ':removed removed',
    'mark.removed_from' => 'Removed · Importance reached 0',
    'mark.saved' => 'Memory saved',
    'mark.saved_group' => ':count memories saved',
    'mark.text' => 'Memory',
    'mark.weighed' => 'Memories reviewed',
    'mark.weighed_group' => 'Memories reviewed :count times',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Creates a memory of your own with the next memory number. A fact that every agent of the project needs is a note: notes_create.',
    'mcp.tools.create.permanent.description' => 'Whether it never fades and is never weighed. True when the user asked you to remember it, only you need it and it holds for as long as you can see ahead. Never for what you know will pass, such as with a release or a deadline.',
    'mcp.tools.create.text.description' => 'What to keep, in one or two plain sentences.',
    'mcp.tools.create.weight.description' => 'How long it lasts, from 0 to 9.',
    'mcp.tools.delete.description' => 'Deletes a memory.',
    'mcp.tools.delete.memory.description' => 'The id of the memory.',
    'mcp.tools.index.description' => 'Lists your memories a page at a time, heaviest first, with their id, number, text, weight and status; those that faded only when the filter asks for them.',
    'mcp.tools.update.description' => 'Changes a memory; what is left out stays.',
    'mcp.tools.update.memory.description' => 'The id of the memory.',
    'mcp.tools.update.status.description' => 'The new status: permanent for one that must never fade, only in very rare cases, or active to let it fade again.',
    'mcp.tools.update.text.description' => 'What to keep, in one or two plain sentences.',
    'mcp.tools.update.weight.description' => 'How long it lasts, from 0 to 9.',
    'mcp.tools.weigh_memories.description' => 'Gives several of your memories a new weight each, from 0 to 9. A memory at 0 fades at the next compaction.',
    'mcp.tools.weigh_memories.done' => 'Weighed the memories',
    'mcp.tools.weigh_memories.memories.description' => 'The memories to weigh, each with its new weight.',
    'mcp.tools.weigh_memories.memory.description' => 'The id of the memory.',
    'mcp.tools.weigh_memories.weight.description' => 'The new weight, from 0 to 9.',

    // ----------[ Overview ]----------

    'overview.heading' => 'Your memories',
    'overview.memory' => '- Memory :number (memory::id, weight :weight): :memory',
    'overview.permanent' => '- Memory :number (memory::id, permanent): :memory',

    // ----------[ Reader Status ]----------

    'reader_status' => 'Status',

    // ----------[ Reader Weight ]----------

    'reader_weight' => 'Importance',

    // ----------[ Resource ]----------

    'resource.created_notice' => 'Memory created',

    // ----------[ Settings ]----------

    'settings.description.context_percents_at' => 'When the context is this full, the agent is asked to save what it needs and review its memories.',
    'settings.description.permanent_review_from' => 'From this many permanent memories on, an agent is asked after each compaction to go through them. Once it holds more, each permanent memory it saves says so.',
    'settings.label.permanent_review_from' => 'Review permanent memories from',
    'settings.description.tokens_between_marks' => 'If two review points are closer than this, only the lower one is used, so the agent has room to save.',
    'settings.description.tool_uses_before' => 'An agent that takes this many steps without saving a memory is asked for one before it stops.',
    'settings.label.context_percents_at' => 'Review memories at',
    'settings.label.tokens_between_marks' => 'Minimum gap between reviews',
    'settings.label.tool_uses_before' => 'Ask for a memory after',
    'settings.unit.memories' => 'permanent memories',
    'settings.unit.percent_full' => '% full',
    'settings.unit.steps' => 'steps',
    'settings.unit.tokens' => 'tokens',

    // ----------[ Standing ]----------

    'standing.weight' => 'Importance :weight',

    // ----------[ Status ]----------

    'status.label.active' => 'Active',
    'status.label.faded' => 'Expired',
    'status.label.permanent' => 'Permanent',

    // ----------[ Title ]----------

    'title' => 'Memories',

    // ----------[ Search ]----------

    'search.memory' => 'Memory',
];
