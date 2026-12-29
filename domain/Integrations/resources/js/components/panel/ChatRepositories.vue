<script setup lang="ts">
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import { usePanelListPlace } from "@shared/panelListPlace";
import { translate } from "@shared/translate";
import { useKeptValue } from "@shared/useKeptValue";
import { useHostedActions } from "@shared/usePageActions";
import type { ChatRepositoryLineData } from "@generated/types/integrations";
import ChatRepositoryRow from "./ChatRepositoryRow.vue";

/**
 * The repositories the agents of a chat reach. One that is taken off stays in its place with Undo until the card closes,
 * also when the card moves to another place.
 */

// ----------[ Types ]----------

type RemovedLine = { line: ChatRepositoryLineData; place: number };

// ----------[ Setup ]----------

const props = defineProps<{
    repositories: ChatRepositoryLineData[];
    emptyNote: string | null;
    canAdd: boolean;
}>();

defineEmits<{
    add: [];
}>();

// ----------[ Composables ]----------

const removed = useKeptValue<RemovedLine[]>(`removed-repositories:${usePanelListPlace().address}`, []);
const { choose } = useHostedActions();

// ----------[ Computed ]----------

const removedKeys = computed(() => new Set(removed.value.map((gone) => gone.line.key)));

const lines = computed(() => {
    const shown = props.repositories.filter((line) => !removedKeys.value.has(line.key));

    removed.value.forEach((gone) => shown.splice(gone.place, 0, gone.line));

    return shown;
});

const count = computed(() => props.repositories.filter((line) => !removedKeys.value.has(line.key)).length);

// ----------[ Methods ]----------

function remove(line: ChatRepositoryLineData): void {
    if (!line.remove) return;

    const place = lines.value.findIndex((shown) => shown.key === line.key);

    removed.value = [...removed.value, { line, place }].sort((one, other) => one.place - other.place);
    choose(line.remove);
}

function undo(line: ChatRepositoryLineData): void {
    if (!line.undo) return;

    removed.value = removed.value.filter((gone) => gone.line.key !== line.key);
    choose(line.undo);
}
</script>

<template>
    <section class="flex flex-col gap-2" data-chat-repositories>
        <header class="flex min-h-7 items-center gap-2">
            <h3 class="m-0 text-field font-medium text-text">
                {{ translate("integrations.frontend.chat_panel.repositories") }}
            </h3>
            <template v-if="count > 0">
                <span class="text-small text-text-3 tabular-nums">{{ count }}</span>
            </template>
            <span class="flex-1" />
            <template v-if="canAdd">
                <GhostButton size="small" class="-mr-2" data-add-repository @click="$emit('add')">
                    <Icon name="plus" :size="14" />
                    {{ translate("integrations.frontend.chat_panel.add") }}
                </GhostButton>
            </template>
        </header>
        <ul class="m-0 list-none divide-y divide-line rounded-card border border-border p-0">
            <template v-for="line in lines" :key="line.key">
                <ChatRepositoryRow
                    :repository="line"
                    :is-removed="removedKeys.has(line.key)"
                    @remove="remove(line)"
                    @undo="undo(line)"
                    @ask="line.ask && choose(line.ask)"
                />
            </template>
            <template v-if="lines.length === 0">
                <li class="flex min-h-10 items-center gap-2 px-3.5 text-field text-text-3" data-no-repositories>
                    <span class="flex-1">{{ translate("integrations.frontend.chat_panel.none") }}</span>
                    <span class="text-small">{{ emptyNote }}</span>
                </li>
            </template>
        </ul>
    </section>
</template>
