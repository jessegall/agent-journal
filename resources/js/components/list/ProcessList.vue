<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { vAutoAnimate } from "@formkit/auto-animate/vue";
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import ProcessListItem from "@components/list/ProcessListItem.vue";
import { LIST_MOTION } from "@shared/listMotion";
import { translate } from "@shared/translate";
import { usePanelListPages } from "@shared/usePanelListPages";
import { addressOf } from "@shared/usePageVisit";
import type { ProcessListData } from "@/generated/types/core";

/**
 * The processes of agents, in the settings and beside a chat: how many places are taken, and below it what runs, what
 * waits and what ended. A line glides to its new place, and the older ones are read a page at a time.
 */

// ----------[ Setup ]----------

defineProps<{
    processes: ProcessListData;
}>();

defineOptions({
    inheritAttrs: false,
});

const ENDED = "ended";

// ----------[ Composables ]----------

const page = usePage();
const { showOlder } = usePanelListPages(() => [], "processes");

// ----------[ Computed ]----------

const openAddress = computed(() => page.url.split(/[?#]/, 1)[0]);
</script>

<template>
    <section class="pb-4 @2xl/page:px-4" data-process-list>
        <p class="px-4 py-2.5 text-small text-text-3 tabular-nums" data-process-slots>{{ processes.slots }}</p>
        <ul v-auto-animate="LIST_MOTION" role="list" class="m-0 list-none p-0">
            <template v-for="item in processes.items" :key="item.id">
                <li>
                    <ProcessListItem :item="item" :selected="addressOf(item.href) === openAddress" />
                </li>
            </template>
        </ul>
        <template v-if="processes.items.length === 0">
            <EmptyState density="panel" icon="command" :title="processes.emptyText" />
        </template>
        <template v-if="processes.hasOlder">
            <BaseButton
                class="block w-full px-4 py-2.5 text-left text-small text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                data-process-list-older
                @click="showOlder(ENDED)"
            >
                {{ translate("core.frontend.list.panel_list.show_older") }}
            </BaseButton>
        </template>
    </section>
</template>
