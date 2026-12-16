<script setup lang="ts">
import { computed } from "vue";
import DragGhost from "@components/display/DragGhost.vue";
import { toolkitDrag } from "../../composables/toolkitDrag";

/**
 * The toolkit that is dragged, beside the pointer: its name and its commands.
 */

// ----------[ Computed ]----------

const commands = computed(() => toolkitDrag.drag.value?.item.block.commands.map((command) => command.name).join(" "));
</script>

<template>
    <template v-if="toolkitDrag.drag.value">
        <DragGhost :x="toolkitDrag.drag.value.x" :y="toolkitDrag.drag.value.y">
            <p class="font-medium text-text">{{ toolkitDrag.drag.value.item.block.name }}</p>
            <p class="truncate font-mono text-small text-text-3">{{ commands }}</p>
        </DragGhost>
    </template>
</template>
