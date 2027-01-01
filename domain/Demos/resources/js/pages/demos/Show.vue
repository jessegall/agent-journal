<script setup lang="ts">
import { Link, useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import DangerButton from "@components/button/DangerButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import AlertDialog from "@components/dialog/AlertDialog.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import PageBar from "@components/layout/PageBar.vue";
import PagesButton from "@components/layout/PagesButton.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import Breadcrumbs from "@components/navigation/Breadcrumbs.vue";
import { translate } from "@shared/translate";
import type { DemoShowPage } from "@generated/types/demos";

/**
 * The page of one demo: its state, and for who manages its project the buttons that start, stop and delete it.
 */

// ----------[ Setup ]----------

const props = defineProps<DemoShowPage>();

// ----------[ State ]----------

const isDeleting = ref(false);
const acting = useForm({});

// ----------[ Computed ]----------

const action = computed(() => {
    if (props.demo.state === "running" || props.demo.state === "idle") return "open";
    if (props.demo.state === "starting") return "stop";

    return props.demo.state === "failed" ? "try_again" : "start";
});

// ----------[ Methods ]----------

function start(): void {
    acting.post(props.startHref, { preserveScroll: true });
}

function stop(): void {
    acting.post(props.stopHref, { preserveScroll: true });
}

function remove(): void {
    acting.delete(props.deleteHref);
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-1 flex-col">
        <PageBar class="gap-2 pr-3 pl-4 text-body">
            <PagesButton />
            <Breadcrumbs :steps="breadcrumbs" :title="name">
                <span class="block truncate font-medium">{{ translate("demos.frontend.show.demo") }}</span>
            </Breadcrumbs>
            <Menu v-if="canManage" :label="translate('demos.frontend.show.more')">
                <MenuItem v-if="action === 'open'" @select="stop">{{ translate("demos.frontend.show.stop") }}</MenuItem>
                <MenuItem @select="isDeleting = true">{{ translate("demos.frontend.show.delete") }}</MenuItem>
            </Menu>
            <span class="flex-1" />
            <template v-if="canManage">
                <Link v-if="action === 'open'" :href="openHref" target="_blank" rel="noopener noreferrer">
                    <PrimaryButton size="small">{{ translate("demos.frontend.show.open") }}</PrimaryButton>
                </Link>
                <SecondaryButton v-else-if="action === 'stop'" :disabled="acting.processing" @click="stop">
                    {{ translate("demos.frontend.show.stop") }}
                </SecondaryButton>
                <PrimaryButton v-else size="small" :disabled="acting.processing" @click="start">
                    {{ translate(`demos.frontend.show.${action}`) }}
                </PrimaryButton>
            </template>
        </PageBar>
        <div class="flex min-h-0 flex-1 flex-col overflow-y-auto md:flex-row" scroll-region>
            <div class="flex-1 px-5 pt-6 pb-12">
                <h1 class="text-title font-semibold">{{ name }}</h1>
                <StateBadge class="mt-2" :label="demo.stateLabel" :tone="demo.tone" />
            </div>
            <aside class="flex w-full flex-col gap-4 border-line px-5 py-6 md:w-64 md:border-l">
                <h2 class="font-semibold">{{ translate("demos.frontend.show.details") }}</h2>
                <div>
                    <p class="text-text-3">{{ translate("demos.frontend.show.project") }}</p>
                    <Link :href="projectHref" class="underline">{{ projectName }}</Link>
                </div>
            </aside>
        </div>
        <AlertDialog
            :open="isDeleting"
            :title="translate('demos.frontend.show.delete_title', { name })"
            :description="translate('demos.frontend.show.delete_text')"
            @close="isDeleting = false"
        >
            <template #footer>
                <SecondaryButton @click="isDeleting = false">
                    {{ translate("demos.frontend.show.cancel") }}
                </SecondaryButton>
                <DangerButton :disabled="acting.processing" @click="remove">
                    {{ translate("demos.frontend.show.delete") }}
                </DangerButton>
            </template>
        </AlertDialog>
    </div>
</template>
