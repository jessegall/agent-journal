<?php

declare(strict_types=1);

return [
    // ----------[ Card ]----------

    'card.from_memory.faded' => 'Faded',
    'card.from_memory.label' => 'Memory :number',
    'card.from_memory.weight' => 'Weight :weight',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this memory?',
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

    // ----------[ Events ]----------

    'events.created.activity_line' => 'Saved memory :number',
    'events.created.memory_label' => 'Memory',
    'events.memories_weighed.activity_line' => 'Weighed :count memories',
    'events.updated.activity_line' => 'Revised memory :number',
    'events.updated.memory_label' => 'Memory',

    // ----------[ From Memory ]----------

    'from_memory.title' => 'Memory :number',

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

    // ----------[ Navigation ]----------

    'navigation.label' => 'Memories',

    // ----------[ Reader Status ]----------

    'reader_status' => 'Status',

    // ----------[ Reader Weight ]----------

    'reader_weight' => 'Weight',

    // ----------[ Refused ]----------

    'refused.ended' => 'Memory :number has ended; it cannot move to :status.',
    'refused.not_owned' => 'Memory :number belongs to another actor.',

    // ----------[ Resource ]----------

    'resource.created_notice' => 'Memory created.',

    // ----------[ Settings ]----------

    'settings.label.context_percents_at' => 'Context percents at which an agent weighs its memories',
    'settings.label.memories_shown_to' => 'Memories shown to an agent at a session start',
    'settings.label.tool_uses_before' => 'Tool uses before an agent must make or weigh a memory',

    // ----------[ States ]----------

    'states.root.hold_until_kept' => 'Make a memory of what you must still know, or weigh the ones you have, before you stop.',
    'states.root.hold_until_weighed' => 'Weigh every memory you hold with memory_weigh before you stop.',
    'states.root.line_of' => 'Memory :number (weight :weight): :memory',
    'states.root.review_at_mark.text' => 'Your context is :percent% full. Weigh every memory you hold now with memory_weigh: a weight from 0 to 9 each, 0 for one you no longer need.',

    // ----------[ Title ]----------

    'title' => 'Memories',
];
