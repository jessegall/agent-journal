<script setup lang="ts">
import { useTemplateRef } from "vue";
import ListBox from "@components/list/ListBox.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { PluginFolderOfferData } from "@generated/types/plugins";
import { numberText } from "../composables/findingNumbers";
import PluginFolderName from "./PluginFolderName.vue";

/**
 * The folders offered for a list, each with how many files it is about. One that is in the list already names the list
 * and cannot be chosen.
 */

// ----------[ Setup ]----------

defineProps<{
    id: string;
    label: string;
    listName: string;
    offers: readonly PluginFolderOfferData[];
}>();

const emit = defineEmits<{
    choose: [pattern: string];
}>();

const activeId = defineModel<string | null>("activeId", { default: null });

// ----------[ State ]----------

const list = useTemplateRef<InstanceType<typeof ListBox>>("list");

// ----------[ Exports ]----------

defineExpose({
    controlKeys: (event: KeyboardEvent): void => list.value?.controlKeys(event),
    chooseActive: (): void => list.value?.chooseActive(),
});
</script>

<template>
    <ListBox :id="id" ref="list" v-model:active-id="activeId" size="bare" :label="label">
        <template v-for="(offer, place) in offers" :key="offer.pattern">
            <MenuItem
                :id="`${id}-${place}`"
                option
                class="min-h-7.5 disabled:opacity-100! max-[760px]:min-h-11"
                :disabled="offer.isListed"
                :data-plugin-folder-offer="offer.pattern"
                @click="emit('choose', offer.pattern)"
            >
                <PluginFolderName
                    class="block text-small whitespace-normal max-[760px]:text-body"
                    :pattern="offer.pattern"
                    :is-quiet="offer.isListed"
                />
                <template #trailing>
                    <span class="text-small text-text-3 tabular-nums">
                        {{ offer.isListed ? listName : numberText(offer.count) }}
                    </span>
                </template>
            </MenuItem>
        </template>
    </ListBox>
</template>
