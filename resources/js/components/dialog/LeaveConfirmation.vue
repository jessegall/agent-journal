<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted, onUnmounted, shallowRef } from "vue";
import AlertDialog from "@components/dialog/AlertDialog.vue";
import DangerButton from "@components/button/DangerButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * Asks before a page with unsaved work is left for an address outside its own part of the journal, or the tab is closed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    prompt: { title: string; description: string };
    isUnsaved: () => boolean;
    within: string;
}>();

const emit = defineEmits<{
    leave: [];
}>();

// ----------[ State ]----------

const wantedAddress = shallowRef<URL | null>(null);

// ----------[ Lifecycle ]----------

onUnmounted(
    router.on("before", (event) => {
        const { visit } = event.detail;
        const isInside = visit.url.pathname.startsWith(props.within);

        if (visit.method !== "get" || visit.prefetch || isInside || !props.isUnsaved()) return;

        event.preventDefault();
        wantedAddress.value = visit.url;
    }),
);

onMounted(() => window.addEventListener("beforeunload", holdTab));
onBeforeUnmount(() => window.removeEventListener("beforeunload", holdTab));

// ----------[ Methods ]----------

function holdTab(event: BeforeUnloadEvent): void {
    if (props.isUnsaved()) event.preventDefault();
}

function stay(): void {
    wantedAddress.value = null;
}

function leave(): void {
    const address = wantedAddress.value;

    stay();
    emit("leave");

    if (address) router.visit(address);
}
</script>

<template>
    <template v-if="wantedAddress">
        <AlertDialog
            :open="true"
            v-bind="prompt"
            initial-focus="[data-leave-stay]"
            data-leave-confirmation
            @close="stay"
        >
            <template #mark><Icon name="warning" :size="16" /></template>
            <template #footer>
                <GhostButton data-leave-stay @click="stay">
                    {{ translate("core.frontend.dialog.leave_confirmation.stay") }}
                </GhostButton>
                <DangerButton data-leave-go @click="leave">
                    {{ translate("core.frontend.dialog.leave_confirmation.leave") }}
                </DangerButton>
            </template>
        </AlertDialog>
    </template>
</template>
