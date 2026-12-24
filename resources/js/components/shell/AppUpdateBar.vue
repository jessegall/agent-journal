<script setup lang="ts">
import { usePage, usePoll } from "@inertiajs/vue3";
import { computed, watchEffect } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import NoticeBar from "@components/feedback/NoticeBar.vue";
import UpdateBar from "@components/feedback/UpdateBar.vue";
import { versionReloader } from "@/framework/versionReloader";
import { useHealth } from "@shared/health";
import { translate } from "@shared/translate";

/**
 * The update the journal works on, above every page: it reads the update again while it runs, through the restart that
 * ends it, and stays a few minutes after it finished or failed. A page that keeps typed text from being loaded anew says
 * so in its place. An update that is over leaves its place to an alert on the journal's health.
 */

// ----------[ Setup ]----------

const POLL_INTERVAL = 2000;

// ----------[ Composables ]----------

const page = usePage();
const health = useHealth();
const barPoll = usePoll(POLL_INTERVAL, { only: ["updateBar"] }, { autoStart: false, background: "pause" });

// ----------[ Computed ]----------

const bar = computed(() => page.props.updateBar);
// The headline names the version, and this bar stays for as long as its page is not loaded anew.
const HEADLINE_AT_LOAD = bar.value?.headline;
const isPageOlder = computed(() => bar.value?.headline !== HEADLINE_AT_LOAD);
const isCovered = computed(() => bar.value?.status !== "working" && (health.value?.alerts.length ?? 0) > 0);
const isReloadWaiting = computed(() => versionReloader.isWaiting.value);

// ----------[ Watchers ]----------

watchEffect(followUpdate);

// ----------[ Methods ]----------

function followUpdate(): void {
    if (bar.value?.status === "working") {
        barPoll.start();
    } else {
        barPoll.stop();
    }
}
</script>

<template>
    <template v-if="isReloadWaiting">
        <NoticeBar :text="translate('core.frontend.shell.app_update_bar.reload_notice')" data-reload-notice>
            <SecondaryButton size="small" @click="versionReloader.reload()">
                {{ translate("core.frontend.shell.app_update_bar.reload") }}
            </SecondaryButton>
        </NoticeBar>
    </template>
    <template v-else-if="bar && !isCovered">
        <UpdateBar :bar="bar" :is-page-older="isPageOlder" data-app-update-bar @reload="versionReloader.reload()" />
    </template>
</template>
