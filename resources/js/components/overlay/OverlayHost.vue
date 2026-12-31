<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { useEventListener } from "@vueuse/core";
import { nextTick, onUnmounted, useTemplateRef, watch } from "vue";
import { historyClaimRegistry } from "@/framework/historyClaims";
import { translate } from "@shared/translate";
import { overlayAddress, OVERLAY_NAME, OWN_PAGE_HEADER, type OverlayWord } from "@shared/overlay";

/**
 * Holds the frame over the open page. Opening takes one step in the history, so Back closes it; the page under it is
 * never drawn anew, and the pressed link has the keyboard again after.
 */

// ----------[ Setup ]----------

const ENTRY = "journalOverlay";
const STOP_CLAIMING = historyClaimRegistry.add(claim);

// ----------[ State ]----------

let opener: Element | null = null;
let isStepping = false;
const frame = useTemplateRef<HTMLIFrameElement>("frame");

// ----------[ Watchers ]----------

watch(overlayAddress, show);

// ----------[ Lifecycle ]----------

useEventListener("message", hear);

onUnmounted(() => {
    STOP_CLAIMING();
    overlayAddress.value = null;
    cover(false);
});

// ----------[ Methods ]----------

async function show(address: string | null, before: string | null): Promise<void> {
    if (address === null) return leave();
    if (before !== null) return;

    opener = document.activeElement;
    cover(true);

    if (history.state?.[ENTRY] === undefined) history.pushState({ ...history.state, [ENTRY]: address }, "");

    await nextTick();
    frame.value?.focus();
}

function cover(isCovered: boolean): void {
    document.getElementById("app")?.toggleAttribute("inert", isCovered);
}

function leave(): void {
    cover(false);

    if (opener instanceof HTMLElement && opener.isConnected) opener.focus();

    opener = null;
}

function close(): void {
    if (overlayAddress.value === null) return;

    overlayAddress.value = null;

    if (history.state?.[ENTRY] !== undefined) {
        isStepping = true;
        history.back();
    }
}

function claim(): boolean {
    const address = history.state?.[ENTRY] as string | undefined;

    if (isStepping) {
        isStepping = false;

        return true;
    }

    if (overlayAddress.value !== null) {
        overlayAddress.value = null;

        return true;
    }

    if (address === undefined) return false;

    overlayAddress.value = address;

    return true;
}

function hear(event: MessageEvent<OverlayWord | null>): void {
    if (event.origin !== window.location.origin || event.source !== frame.value?.contentWindow) return;

    if (event.data?.overlay === "close") return close();

    if (event.data?.overlay === "go") go(event.data.href, event.data.isOwnPage);
}

function go(href: string, isOwnPage: boolean): void {
    overlayAddress.value = null;
    router.visit(href, { replace: true, headers: isOwnPage ? { [OWN_PAGE_HEADER]: "1" } : {} });
}
</script>

<template>
    <Teleport to="body">
        <iframe
            v-if="overlayAddress !== null"
            ref="frame"
            :name="OVERLAY_NAME"
            :src="overlayAddress"
            :title="translate('core.frontend.overlay.title')"
            class="fixed inset-0 z-(--z-dialog) h-dvh w-full border-0 bg-bg"
            data-overlay-frame
        />
    </Teleport>
</template>
