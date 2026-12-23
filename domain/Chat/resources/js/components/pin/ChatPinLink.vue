<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, useTemplateRef } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { rememberAsked } from "@shared/askedActions";
import { isDifferentSite } from "@shared/externalSite";
import { provideMenuCapability } from "@shared/menuActions";
import { translate } from "@shared/translate";
import { useMenuTarget } from "@shared/useContextMenu";
import { chatPin } from "../../menuActions";
import { isNewPin } from "./pinWords";
import type { ChatPinData } from "@generated/types/chat";

/**
 * The link of a pin, with the icon of what it opens before its words: another site in a new tab, anything of the
 * journal in place. It has the menu of the pin. Pressing a new one records that the viewer opened it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    pin: ChatPinData;
}>();

const ICON_SIZE = 14;
const VISIT = { preserveScroll: true, preserveState: true };

// ----------[ State ]----------

const link = useTemplateRef<{ $el: HTMLElement }>("link");

// ----------[ Composables ]----------

const pinTarget = useMenuTarget(() => ({
    key: "chat.pin",
    subject: props.pin.key,
    capabilities: [provideMenuCapability(chatPin, { open: () => link.value?.$el.click() })],
}));

// ----------[ Computed ]----------

const isNew = computed(() => isNewPin(props.pin));
const isOutside = computed(() => isDifferentSite(props.pin.href));

const label = computed(() => {
    const words = `${props.pin.text}. ${props.pin.source}`;
    const destination = isNew.value ? `${translate("chat.frontend.pins.new")}. ${words}` : words;

    return isOutside.value ? `${destination}, ${translate("chat.frontend.pins.new_tab")}` : destination;
});

// ----------[ Methods ]----------

function recordOpened(): void {
    const { open } = props.pin;

    if (open === null || open.href === null || !isNew.value) return;

    router.visit(open.href, {
        method: open.method,
        only: ["pins"],
        async: true,
        showProgress: false,
        preserveScroll: true,
        preserveState: true,
        preserveUrl: true,
        ...rememberAsked(open),
    });
}
</script>

<template>
    <BaseButton
        ref="link"
        v-bind="isOutside ? {} : VISIT"
        :href="pin.href"
        :aria-label="label"
        :data-context-menu="pinTarget.mark"
        class="flex min-w-0 text-left text-text transition-colors duration-(--duration-hover) hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
        data-pin-link
        @click="recordOpened"
    >
        <slot name="icon" :is-new="isNew">
            <Icon :name="pin.icon" :size="ICON_SIZE" class="flex-none text-text-3" />
        </slot>
        <slot :is-new="isNew" />
    </BaseButton>
</template>
