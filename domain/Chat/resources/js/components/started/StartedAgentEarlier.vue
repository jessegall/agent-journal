<script setup lang="ts">
import { ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import RichText from "@components/text/RichText.vue";
import { clockTime } from "@shared/format";
import { translate } from "@shared/translate";
import type { WorkMessageEntryData } from "@generated/types/chat";

/**
 * The messages before the newest one of a box, behind one press.
 */

// ----------[ Setup ]----------

defineProps<{
    entries: WorkMessageEntryData[];
}>();

// ----------[ State ]----------

const isOpen = ref(false);
</script>

<template>
    <div>
        <BaseButton
            class="mt-0.5 -ml-1 flex h-6 items-center gap-1 rounded-control px-1 text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
            :aria-expanded="isOpen"
            data-started-agent-before
            @click="isOpen = !isOpen"
        >
            <Icon name="chevron" :size="12" :class="{ 'rotate-90': isOpen }" />
            {{
                isOpen
                    ? translate("chat.frontend.list.started_agent.newest_only")
                    : translate("chat.frontend.list.started_agent.before", { count: entries.length })
            }}
        </BaseButton>
        <template v-if="isOpen">
            <ol class="my-1 flex flex-col gap-2 border-l-2 border-line pl-2.5">
                <template v-for="entry in entries" :key="entry.id">
                    <li class="[overflow-wrap:anywhere]">
                        <span class="flex text-small text-text-3">
                            <span class="font-medium text-text-2">{{ entry.author.name }}</span>
                            <time class="ml-auto text-meta tabular-nums" :datetime="entry.at">
                                {{ clockTime(entry.at) }}
                            </time>
                        </span>
                        <RichText class="text-field leading-[1.55]" :html="entry.html" />
                    </li>
                </template>
            </ol>
        </template>
    </div>
</template>
