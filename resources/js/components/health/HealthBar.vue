<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import HealthBarButton from "@components/button/HealthBarButton.vue";
import HealthBarList from "@components/health/HealthBarList.vue";
import SolvedAlertBar from "@components/health/SolvedAlertBar.vue";
import Icon from "@components/icon/Icon.vue";
import SlidingBar from "@components/layout/SlidingBar.vue";
import { messageTime, span } from "@shared/format";
import { useHealth, useHealthBroadcasts, useSolvedAlert } from "@shared/health";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import { useQuietPost } from "@shared/useQuietPost";
import { pathOf } from "@shared/pathOf";

/**
 * The red bar above every page while a measure of the journal is over its limit: the heaviest alert with its value, since
 * when and its cause, the others in a list, and the ways to see it or keep it quiet for an hour. An update that runs takes
 * its place, as that slows the journal down on purpose. A solved alert shows a moment as a green line.
 */

// ----------[ Composables ]----------

const page = usePage();
const health = useHealth();
const now = useNow();
const { solved, hide } = useSolvedAlert();
const { isSending, send } = useQuietPost();

// ----------[ Computed ]----------

const isUpdating = computed(() => page.props.updateBar?.status === "working");
const alert = computed(() => health.value?.alerts[0] ?? null);
const lasted = computed(() => (alert.value?.since ? span(alert.value.since, now.value) : ""));

const since = computed(() => {
    if (!alert.value?.since) return "";

    const time = messageTime(alert.value.since, now.value);

    return translate("core.frontend.shell.health.since", { time, span: lasted.value });
});

const isAlertOpen = computed(() => {
    if (alert.value === null) return false;

    return pathOf(page.url) === pathOf(alert.value.href);
});

// ----------[ Lifecycle ]----------

useHealthBroadcasts();
</script>

<template>
    <SlidingBar :is-shown="!isUpdating && (alert !== null || solved !== null)">
        <template v-if="health && alert">
            <div
                role="alert"
                class="flex h-10 flex-none items-center gap-2.5 bg-danger-fill pr-2 pl-4 text-small text-on-danger max-[760px]:h-auto max-[760px]:min-h-14 max-[760px]:py-1.5 max-[760px]:pl-3.5"
                data-health-bar
            >
                <Icon name="alert" :size="16" class="alert-blink flex-none" />
                <p class="flex min-w-0 flex-1 items-baseline gap-3 tabular-nums max-[760px]:hidden">
                    <strong class="flex-none text-[13.5px] font-semibold">{{ alert.title }}</strong>
                    <span class="flex-none">{{ alert.valueOfTotal }}</span>
                    <span class="flex-none">{{ since }}</span>
                    <span class="min-w-0 truncate" data-health-bar-cause>{{ alert.cause }}</span>
                </p>
                <p class="min-w-0 flex-1 leading-[1.35] tabular-nums min-[761px]:hidden">
                    <strong class="block truncate text-[13.5px] font-semibold">{{ alert.title }}</strong>
                    <span class="block truncate">{{ alert.valueOfTotal }} · {{ lasted }}</span>
                </p>
                <template v-if="health.alerts.length > 1">
                    <HealthBarList :health="health" />
                </template>
                <template v-if="!isAlertOpen">
                    <template v-if="alert.ignoreHref">
                        <HealthBarButton
                            class="max-[760px]:hidden"
                            :pending="isSending"
                            data-health-ignore
                            @click="send(alert.ignoreHref)"
                        >
                            <span :class="{ invisible: isSending }">
                                {{ translate("core.frontend.shell.health.ignore") }}
                            </span>
                        </HealthBarButton>
                    </template>
                    <HealthBarButton :href="alert.href" primary data-health-show>
                        {{ translate("core.frontend.shell.health.show") }}
                    </HealthBarButton>
                </template>
            </div>
        </template>
        <template v-else-if="solved">
            <SolvedAlertBar :solved="solved" @close="hide" />
        </template>
    </SlidingBar>
</template>
