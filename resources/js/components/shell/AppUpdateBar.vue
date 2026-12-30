<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import NoticeBar from "@components/feedback/NoticeBar.vue";
import UpdateBar from "@components/feedback/UpdateBar.vue";
import SlidingBar from "@components/layout/SlidingBar.vue";
import { versionReloader } from "@/framework/versionReloader";
import { useHealth } from "@shared/health";
import { translate } from "@shared/translate";
import type { UpdateBarData } from "@/generated/types/core";

/**
 * Shows the journal's live update status above every page, including its result after the server reconnects.
 * An update that is over leaves its place to an alert on the journal's health. The headline names the version, so another
 * one than at the load says that the page is older, which loads anew once the update is done. A page that waits with
 * that offers to do so.
 */

// ----------[ State ]----------

const closedState = ref<string | null>(null);
const headlineAtLoad = ref(usePage().props.updateBar?.headline);

// ----------[ Composables ]----------

const page = usePage();
const health = useHealth();

// ----------[ Computed ]----------

const bar = computed(() => page.props.updateBar);
const isPageOlder = computed(() => bar.value?.headline !== headlineAtLoad.value);
const isCovered = computed(() => bar.value?.status !== "working" && Boolean(health.value?.alerts.length));
const unsaved = computed(() => versionReloader.unsaved.value);
const isClosed = computed(() => Boolean(bar.value) && stateOf(bar.value) === closedState.value);
const isUpdateShown = computed(() => Boolean(bar.value) && !isCovered.value && !isClosed.value);

// ----------[ Watchers ]----------

watch(
    () => (isPageOlder.value && bar.value?.status === "done" ? bar.value.headline : null),
    (update) => {
        if (update !== null) versionReloader.reloadAfterUpdate(update);
    },
);

// ----------[ Methods ]----------

function stateOf(update: UpdateBarData | null): string {
    return `${update?.status} ${update?.headline}`;
}
</script>

<template>
    <SlidingBar :is-shown="unsaved || isUpdateShown">
        <template v-if="unsaved">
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
