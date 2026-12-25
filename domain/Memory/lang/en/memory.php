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

    'domain.description' => 'Agents remember what matters between conversations, and you can read and weigh what they keep.',
    'domain.title' => 'Memory',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Things agents need to remember',
    'empty_notice.title' => 'No memories yet',

    // ----------[ Filters ]----------

    'filters.list.label.active' => 'Active',
    'filters.list.label.all' => 'All',
    'filters.list.label.faded' => 'Faded',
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
    'mark.removed_from' => 'Forgotten · Importance was 0',
    'mark.saved' => 'Memory saved',
    'mark.saved_group' => ':count memories saved',
    'mark.text' => 'Memory',
    'mark.weighed' => 'Memories reviewed',
    'mark.weighed_group' => 'Memories reviewed :count times',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Creates a memory of your own with the next memory number. A fact that every agent of the project needs is a note: notes_create.',
    'mcp.tools.create.permanent.description' => 'Whether it never fades and is never weighed. True when the user asked you to remember it and only you need it. Otherwise only in very rare cases: for what stays true for you as long as you live.',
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
    'overview.left_out' => '- Lighter ones left out: :count. Read them with memories_index.',
    'overview.memory' => '- Memory :number (memory::id, weight :weight): :memory',
    'overview.permanent' => '- Memory :number (memory::id, permanent): :memory',

    // ----------[ Reader Status ]----------

    'reader_status' => 'Status',

    // ----------[ Reader Weight ]----------

    'reader_weight' => 'Weight',

    // ----------[ Refused ]----------

    'refused.ended' => 'Memory :number is finished and cannot be changed to :status.',

    // ----------[ Resource ]----------

    'resource.created_notice' => 'Memory created',

    // ----------[ Settings ]----------

    'settings.description.context_percents_at' => 'How full an agent\'s context is when it is asked to write down what it must still know and to weigh its memories.',
    'settings.description.memories_shown_to' => 'How many of its heaviest memories an agent reads in its overview.',
    'settings.description.tokens_between_marks' => 'In a small context two of these marks may lie closer together than this. Only the lower one then counts, so the agent has room left to write.',
    'settings.description.tool_uses_before' => 'An agent that worked this many steps without keeping anything is asked for a memory before it stops.',
    'settings.label.context_percents_at' => 'Review memories at',
    'settings.label.memories_shown_to' => 'Memories shown at the start',
    'settings.label.tokens_between_marks' => 'Least distance between two marks',
    'settings.label.tool_uses_before' => 'Ask for a memory after',
    'settings.unit.memories' => 'memories',
    'settings.unit.percent_full' => '% full',
    'settings.unit.steps' => 'steps',
    'settings.unit.tokens' => 'tokens',

    // ----------[ Standing ]----------

    'standing.weight' => 'Weight :weight',

    // ----------[ Status ]----------

    'status.label.active' => 'Active',
    'status.label.faded' => 'Faded',
    'status.label.permanent' => 'Permanent',

    // ----------[ Title ]----------

    'title' => 'Memories',
];
