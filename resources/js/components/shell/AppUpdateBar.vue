<script setup lang="ts">
import { usePage, usePoll } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import NoticeBar from "@components/feedback/NoticeBar.vue";
import UpdateBar from "@components/feedback/UpdateBar.vue";
import { versionReloader } from "@/framework/versionReloader";
import { translate } from "@shared/translate";
import type { UpdateBarData } from "@/generated/types/core";

/**
 * The update the journal works on, above every page: it reads the update again while it runs, through the restart that
 * ends it, and stays a few minutes after it finished or failed. A page that keeps typed text from being loaded anew says
 * so in its place.
 */

// ----------[ Setup ]----------

const POLL_INTERVAL = 2000;

// ----------[ Composables ]----------

const page = usePage<{ updateBar?: UpdateBarData | null }>();
const barPoll = usePoll(POLL_INTERVAL, { only: ["updateBar"] }, { autoStart: false, background: "pause" });

// ----------[ Computed ]----------

const bar = computed(() => page.props.updateBar ?? null);
const isReloadWaiting = computed(() => versionReloader.isWaiting.value);

// ----------[ Watchers ]----------

watch(() => bar.value?.status === "working", followWorking, { immediate: true });

// ----------[ Methods ]----------

function followWorking(isWorking: boolean): void {
    if (isWorking) {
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
    <template v-else-if="bar">
        <UpdateBar :bar="bar" data-app-update-bar />
    </template>
</template>
