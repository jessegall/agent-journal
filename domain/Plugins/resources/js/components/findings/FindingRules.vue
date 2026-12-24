<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { CheckProgressData } from "@generated/types/plugins";
import { translate } from "@shared/translate";

/**
 * The rules a check looked at, each ticked, for a check that found nothing.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    rules: readonly string[];
    progress: CheckProgressData;
}>();

const LIMIT = 20;

// ----------[ State ]----------

const isWhole = ref(false);

// ----------[ Computed ]----------

const hasMore = computed(() => !isWhole.value && props.rules.length > LIMIT + 1);
const shown = computed(() => (hasMore.value ? props.rules.slice(0, LIMIT) : props.rules));
</script>

<template>
    <section :aria-label="translate('plugins.frontend.findings.rules')" data-finding-rules>
        <header class="flex h-7 items-center gap-2 px-4 text-small text-text-3 sm:px-6">
            <h2 class="text-[13.5px] font-semibold text-text">{{ translate("plugins.frontend.findings.rules") }}</h2>
            <span class="tabular-nums">{{ translate("plugins.frontend.findings.of", progress) }}</span>
        </header>
        <ul class="m-0 grid list-none gap-x-6 px-4 py-1 sm:grid-cols-2 sm:px-6">
            <template v-for="rule in shown" :key="rule">
                <li class="flex h-8 items-center gap-2.25 text-body text-text-2">
                    <Icon name="tick" :size="13" class="flex-none text-text-3" />
                    <span class="min-w-0 truncate" :title="rule">{{ rule }}</span>
                </li>
            </template>
            <template v-if="hasMore">
                <li>
                    <BaseButton
                        class="mt-1.5 flex h-8 items-center rounded-control text-body text-text-2 hover:text-text focus-visible:outline-2 focus-visible:outline-focus"
                        @click="isWhole = true"
                    >
                        {{ translate("plugins.frontend.findings.more", { count: rules.length - LIMIT }) }}
                    </BaseButton>
                </li>
            </template>
        </ul>
    </section>
</template>
