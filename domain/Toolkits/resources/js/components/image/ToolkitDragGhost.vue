<script setup lang="ts">
import { computed } from "vue";
import CommandChip from "@components/display/CommandChip.vue";
import DragGhost from "@components/display/DragGhost.vue";
import Icon from "@components/icon/Icon.vue";
import { toolkitDrag } from "../../composables/toolkitDrag";
import { translate } from "@shared/translate";

/**
 * The toolkit that is dragged, beside the pointer: its name, its commands, and what letting go does where it is now.
 */

// ----------[ Computed ]----------

const zone = computed(() => toolkitDrag.drag.value?.over?.zone ?? null);
const isFromImage = computed(() => toolkitDrag.drag.value?.item.isFromImage === true);
const isAdding = computed(() => zone.value === "image" && !isFromImage.value);
const isTakingOut = computed(() => zone.value === "chooser" && isFromImage.value);
</script>

<template>
    <template v-if="toolkitDrag.drag.value">
        <DragGhost :x="toolkitDrag.drag.value.x" :y="toolkitDrag.drag.value.y">
            <p class="flex items-center gap-1.5 font-medium text-text">
                <span class="text-text-3"><Icon name="grip" :size="14" /></span>
                {{ toolkitDrag.drag.value.item.block.name }}
            </p>
            <p class="mt-2 flex flex-wrap gap-1">
                <template v-for="command in toolkitDrag.drag.value.item.block.commands" :key="command.name">
                    <CommandChip :name="command.name" />
                </template>
            </p>
            <template v-if="isAdding">
                <p class="mt-2 text-badge text-tone-work">{{ translate("toolkits.frontend.image.drag_add") }}</p>
            </template>
            <template v-if="isTakingOut">
                <p class="mt-2 text-badge text-danger">{{ translate("toolkits.frontend.image.drag_out") }}</p>
            </template>
        </DragGhost>
    </template>
</template>
