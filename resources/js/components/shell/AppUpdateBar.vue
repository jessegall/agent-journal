<script setup lang="ts">
import { usePage, usePoll } from "@inertiajs/vue3";
import { computed, ref, watchEffect } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import NoticeBar from "@components/feedback/NoticeBar.vue";
import UpdateBar from "@components/feedback/UpdateBar.vue";
import SlidingBar from "@components/layout/SlidingBar.vue";
import { versionReloader } from "@/framework/versionReloader";
import { useHealth } from "@shared/health";
import { translate } from "@shared/translate";
import type { UpdateBarData } from "@/generated/types/core";

/**
 * The update the journal works on, above every page: it reads the update again while it runs, through the restart that
 * ends it, and stays a few minutes after it finished or failed. A page that keeps typed text from being loaded anew says
 * so in its place. An update that is over leaves its place to an alert on the journal's health.
 */

// ----------[ Setup ]----------

const POLL_INTERVAL = 2000;

// ----------[ State ]----------

const closedState = ref<string | null>(null);

// ----------[ Composables ]----------

const page = usePage();
const health = useHealth();
const barPoll = usePoll(POLL_INTERVAL, { only: ["updateBar"] }, { autoStart: false, background: "pause" });

// ----------[ Computed ]----------

const bar = computed(() => page.props.updateBar);
// The headline names the version, and this bar stays for as long as its page is not loaded anew.
const HEADLINE_AT_LOAD = bar.value?.headline;
const isPageOlder = computed(() => bar.value?.headline !== HEADLINE_AT_LOAD);
const isCovered = computed(() => bar.value?.status !== "working" && Boolean(health.value?.alerts.length));
const isReloadWaiting = computed(() => versionReloader.isWaiting.value);
const isClosed = computed(() => Boolean(bar.value) && stateOf(bar.value) === closedState.value);
const isUpdateShown = computed(() => Boolean(bar.value) && !isCovered.value && !isClosed.value);

// ----------[ Watchers ]----------

watchEffect(followUpdate);

// ----------[ Methods ]----------

/** What the update says now; a bar closed at it opens again once that changes. */
function stateOf(update: UpdateBarData | null): string {
    return `${update?.status} ${update?.headline}`;
}

function followUpdate(): void {
    if (bar.value?.status === "working") {
        barPoll.start();
    } else {
        barPoll.stop();
    }
}
</script>

<template>
    <SlidingBar :is-shown="isReloadWaiting || isUpdateShown">
        <template v-if="isReloadWaiting">
            <NoticeBar :text="translate('core.frontend.shell.app_update_bar.reload_notice')" data-reload-notice>
                <SecondaryButton size="small" @click="versionReloader.reload()">
                    {{ translate("core.frontend.shell.app_update_bar.reload") }}
                </SecondaryButton>
            </NoticeBar>
        </template>
        <template v-else-if="bar">
            <UpdateBar
                :bar="bar"
                :is-page-older="isPageOlder"
                data-app-update-bar
                @close="closedState = stateOf(bar)"
                @reload="versionReloader.reload()"
            />
        </template>
    </SlidingBar>
</template>
