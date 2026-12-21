<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import { dayTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import type { ProjectMomentData } from "@generated/types/projects";

/**
 * What happened in a project lately, the newest first, each with its day and time.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    moments: readonly ProjectMomentData[];
}>();

// ----------[ Composables ]----------

const now = useNow();
</script>

<template>
    <template v-if="moments.length > 0">
        <div class="px-6 py-4" data-project-moments>
            <TitledSection :title="title" :level="3" compact>
                <ol class="grid gap-1.5 text-field">
                    <template v-for="moment in moments" :key="`${moment.time} ${moment.text}`">
                        <li class="grid grid-cols-[108px_minmax(0,1fr)] items-baseline gap-2.5">
                            <time class="text-small text-text-3 tabular-nums" :datetime="moment.time">
                                {{ dayTime(moment.time, now) }}
                            </time>
                            <span class="wrap-anywhere text-pretty text-text-2" v-text="moment.text" />
                        </li>
                    </template>
                </ol>
            </TitledSection>
        </div>
    </template>
</template>
