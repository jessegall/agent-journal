<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Agents remember what matters between conversations, and you can read and weigh what they keep.',
    'domain.title' => 'Memory',

    // ----------[ Card ]----------

    'card.from_memory.faded' => 'Faded',
    'card.from_memory.label' => 'Memory :number',
    'card.from_memory.weight' => 'Weight :weight',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this memory?',
    'actions.edit' => 'Edit memory',
    'actions.save' => 'Save',
    'actions.saved' => 'Memory saved.',
    'actions.text_label' => 'Text',
    'actions.weight' => 'Change weight',
    'actions.weight_label' => 'Weight',
    'actions.deleted' => 'Memory deleted.',
    'actions.label' => 'New memory',

    // ----------[ Creation Forms ]----------

    'creation_forms.label' => 'Memory',
    'creation_forms.placeholder' => 'What to keep in mind',
    'creation_forms.submit' => 'Create memory',
    'creation_forms.title' => 'New memory',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A memory is something an agent must not forget, however long its conversation gets.',
    'empty_notice.title' => 'No memories yet',

    // ----------[ From Memory ]----------

    'from_memory.with_meta' => 'Memory :number',

    // ----------[ List Item ]----------

    'list_item.from_memory.line' => 'Memory :number · :standing',
    'list_item.from_memory.standing' => 'Weight :weight',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Creates a memory with the next memory number.',
    'mcp.tools.create.text.description' => 'What to keep, in one or two plain sentences.',
    'mcp.tools.create.weight.description' => 'How long it lasts, from 0 to 9.',
    'mcp.tools.delete.description' => 'Deletes a memory.',
    'mcp.tools.delete.memory.description' => 'The id of the memory.',
    'mcp.tools.update.description' => 'Changes a memory; what is left out stays.',
    'mcp.tools.update.memory.description' => 'The id of the memory.',
    'mcp.tools.update.status.description' => 'The new status.',
    'mcp.tools.update.text.description' => 'What to keep, in one or two plain sentences.',
    'mcp.tools.update.weight.description' => 'How long it lasts, from 0 to 9.',
    'mcp.tools.weigh_memories.description' => 'Gives several of your memories a new weight each, from 0 to 9. A memory at 0 fades at the next compaction.',
    'mcp.tools.weigh_memories.memories.description' => 'The memories to weigh, each with its new weight.',
    'mcp.tools.weigh_memories.number.description' => 'The number of the memory.',
    'mcp.tools.weigh_memories.weight.description' => 'The new weight, from 0 to 9.',
    'mcp.tools.index.description' => 'Lists your memories a page at a time, heaviest first, with their number, text, weight and status; only the active ones unless the filter asks for others.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Memories',

    // ----------[ Reader Status ]----------

    'reader_status' => 'Status',

    // ----------[ Reader Weight ]----------

    'reader_weight' => 'Weight',

    // ----------[ Refused ]----------

    'refused.ended' => 'Memory :number is finished and cannot be changed to :status.',
    'refused.not_owned' => 'Memory :number belongs to someone else.',

    // ----------[ Resource ]----------

    'resource.created_notice' => 'Memory created.',

    // ----------[ Settings ]----------

    'settings.description.context_percents_at' => 'How full an agent\'s context is when it is asked to weigh its memories again.',
    'settings.description.memories_shown_to' => 'The heaviest memories an agent reads when a session starts.',
    'settings.description.tool_uses_before' => 'An agent that worked this many steps without keeping anything is asked for a memory before it stops.',
    'settings.label.context_percents_at' => 'Weigh memories at',
    'settings.label.memories_shown_to' => 'Memories read at the start',
    'settings.label.tool_uses_before' => 'Ask for a memory after',
    'settings.unit.memories' => 'memories',
    'settings.unit.percent_full' => '% full',
    'settings.unit.steps' => 'steps',

    // ----------[ States ]----------

    'states.root.hold_until_kept' => 'Make a memory of what you must still know, or weigh the ones you have, before you stop.',
    'states.root.hold_until_weighed' => 'Weigh every memory you hold with memory_weigh before you stop.',
    'states.root.line_of' => 'Memory :number (weight :weight): :memory',
    'states.root.review_at_mark.text' => 'Your context is :percent% full. Weigh every memory you hold now with memory_weigh: a weight from 0 to 9 each, 0 for one you no longer need.',

    // ----------[ Status ]----------

    'status.label.active' => 'Active',
    'status.label.faded' => 'Faded',

    // ----------[ Title ]----------

    'title' => 'Memories',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Write down something every agent should remember.',

    // ----------[ Mark ]----------

    'mark.count' => '{1} 1 memory|[2,*] :count memories',
    'mark.edited' => 'Edited memory',
    'mark.number' => 'Memory :number',
    'mark.request' => 'Memory request',
    'mark.saved' => 'Saved memory',
    'mark.text' => 'Memory',
    'mark.weighed' => 'Weighed memories',

    // ----------[ Filters ]----------

    'filters.list.label.active' => 'Active',
    'filters.list.label.faded' => 'Faded',
    'filters.list.label.all' => 'All',
];
