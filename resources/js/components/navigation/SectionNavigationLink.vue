<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import HealthCounts from "@components/health/HealthCounts.vue";
import { useHealth } from "@shared/health";
import { translate } from "@shared/translate";
import type { SectionLinkData } from "@/generated/types/core";

/**
 * One link of the section navigation: its label, the brand's bar when it is open, beside Health how many alerts there are,
 * and a dot beside a section where something waits for the user.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    link: SectionLinkData;
}>();

const emit = defineEmits<{
    open: [];
}>();

// ----------[ Composables ]----------

const health = useHealth();

// ----------[ Methods ]----------

function isElsewhere(): boolean {
    return !props.link.isCurrent;
}
</script>

<template>
    <Link
        :href="link.href"
        preserve-scroll
        :on-before="isElsewhere"
        :aria-current="link.isCurrent ? 'page' : undefined"
        class="flex h-8 items-center gap-2 rounded-[7px] px-2.5 text-body text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-[current=page]:bg-sel aria-[current=page]:font-medium aria-[current=page]:text-text"
        @click="emit('open')"
    >
        <template v-if="link.isCurrent">
            <span
                aria-hidden="true"
                data-current-marker
                class="absolute inset-y-2 -left-2 w-0.5 rounded-full bg-brand"
            ></span>
        </template>
        <span class="min-w-0 flex-1 truncate">{{ link.label }}</span>
        <template v-if="link.href === health?.href">
            <HealthCounts />
        </template>
        <template v-if="link.needsUser">
            <span
                class="size-1.75 flex-none rounded-full bg-tone-warn"
                role="img"
                :aria-label="translate('core.frontend.words.needs_you')"
                data-needs-user
            />
        </template>
    </Link>
</template>
