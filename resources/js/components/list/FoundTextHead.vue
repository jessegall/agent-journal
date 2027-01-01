<script setup lang="ts">
import { computed } from "vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import { messageTime } from "@shared/format";

/** The first line of a found text: who wrote it, where it stands and when. */

// ----------[ Setup ]----------

const props = defineProps<{
    writer: string | null;
    place: string | null;
    placeIcon: IconName | null;
    at: string | null;
}>();

// ----------[ Computed ]----------

const time = computed(() => (props.at === null ? null : messageTime(props.at, new Date())));
</script>

<template>
    <span class="flex h-4.5 min-w-0 items-center gap-2 text-small text-text-3 max-sm:gap-1.5">
        <span
            v-if="writer"
            :title="writer"
            class="max-w-1/2 flex-none truncate text-field font-medium text-text max-sm:max-w-none max-sm:min-w-0 max-sm:flex-initial"
            data-found-writer
        >
            {{ writer }}
        </span>
        <span :title="place ?? undefined" class="flex min-w-0 flex-1 items-center gap-1.25 max-sm:min-w-18">
            <Icon v-if="place && writer && placeIcon" :name="placeIcon" :size="12" class="flex-none" />
            <span v-if="place" class="min-w-0 truncate" data-found-place>{{ place }}</span>
        </span>
        <time v-if="time" :datetime="at ?? undefined" class="flex-none pl-2">{{ time }}</time>
    </span>
</template>
