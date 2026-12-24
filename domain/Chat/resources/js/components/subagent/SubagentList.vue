<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import { translate } from "@shared/translate";
import type { SubagentMessageEntryData } from "@generated/types/chat";
import AnswerRequested from "../display/AnswerRequested.vue";
import SubagentHead from "./SubagentHead.vue";
import SubagentMark from "./SubagentMark.vue";

/**
 * Many reports in a row as one box, with the first words of each in a line that opens its subagent.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: SubagentMessageEntryData[];
}>();

// ----------[ Computed ]----------

const several = computed(() => translate("chat.frontend.list.subagent.reports", { count: props.entries.length }));
</script>

<template>
    <article
        class="w-full max-w-120 rounded-[10px] bg-bg-2 pt-[9px] text-text-2"
        :aria-label="several"
        data-subagent-list
    >
        <SubagentHead class="px-3" :entry="entries[0]" :several="several" />
        <ul class="mt-1.5">
            <template v-for="entry in entries" :key="entry.id">
                <li class="border-t border-line">
                    <Link
                        :href="entry.href"
                        preserve-scroll
                        preserve-state
                        class="flex min-h-9 items-center gap-2 px-3 py-1 text-field hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:min-h-11"
                        :class="{ 'rounded-b-[9px]': entry === entries.at(-1) }"
                        data-subagent-row
                    >
                        <SubagentMark />
                        <span class="max-w-1/2 min-w-0 flex-none truncate font-medium text-text">
                            {{ entry.message.name }}
                        </span>
                        <span class="min-w-0 flex-1 truncate">{{ entry.text }}</span>
                        <template v-if="entry.requestsAnswer">
                            <AnswerRequested class="flex-none" />
                        </template>
                    </Link>
                </li>
            </template>
        </ul>
    </article>
</template>
