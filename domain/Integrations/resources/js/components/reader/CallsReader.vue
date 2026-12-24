<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import FilterMenu from "@components/list/FilterMenu.vue";
import ListPager from "@components/list/ListPager.vue";
import Reader from "@components/reader/Reader.vue";
import RecordClose from "@components/reader/RecordClose.vue";
import { dayName } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import type { IntegrationCallLineData, IntegrationCallsPage } from "@generated/types/integrations";
import CallLine from "./CallLine.vue";

/**
 * Every call of an integration, by day, with the way back to its page and what narrows the list.
 */

// ----------[ Types ]----------

type CallDay = { name: string; calls: IntegrationCallLineData[] };

// ----------[ Setup ]----------

const props = defineProps<Pick<IntegrationCallsPage, "callList">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const days = computed(() => {
    const found: CallDay[] = [];

    for (const call of props.callList.calls) {
        const name = dayName(call.at, now.value);

        if (found.at(-1)?.name !== name) found.push({ name, calls: [] });

        found.at(-1)!.calls.push(call);
    }

    return found;
});
</script>

<template>
    <Reader>
        <template #header>
            <header
                class="flex h-11 flex-none items-center gap-2 border-b border-line bg-bg pr-2 pl-3 @max-2xl:pl-2"
                data-calls-header
            >
                <IconButton
                    icon="chevron-back"
                    size="lg"
                    round
                    :label="callList.backLabel"
                    :href="callList.backHref"
                    data-calls-back
                />
                <h2 class="min-w-0 flex-1 truncate text-empty font-semibold text-text">
                    {{ translate("integrations.frontend.calls.title") }}
                </h2>
                <FilterMenu :filters="callList.filters" :only="['callList']" />
                <RecordClose />
            </header>
        </template>
        <div class="flex flex-1 flex-col gap-4 py-4">
            <template v-for="day in days" :key="day.name">
                <section :aria-label="day.name" data-call-day>
                    <h3 class="px-6 pb-1 text-small text-text-3">{{ day.name }}</h3>
                    <ul class="m-0 list-none p-0 [&>li:first-child]:border-t-0">
                        <template v-for="call in day.calls" :key="call.id">
                            <CallLine :call="call" />
                        </template>
                    </ul>
                </section>
            </template>
        </div>
        <ListPager v-bind="callList.pager" :only="['callList']" />
    </Reader>
</template>
