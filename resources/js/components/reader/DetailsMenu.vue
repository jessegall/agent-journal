<script setup lang="ts">
import { computed, nextTick, ref, useTemplateRef } from "vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import {
    chooseDetailsPlace,
    DETAILS_PLACES,
    useDetailsPlace,
    type DetailsPlace,
} from "@components/reader/detailsPlace";
import { translate } from "@shared/translate";

/**
 * Where the details of a record stand: a small button with a menu of the places, the present one ticked. The reader has
 * one in its header and one in the column, and shows the one of the two that fits; it keeps the focus as they change.
 * In a reader too narrow for the column the menu leaves that place out and ticks what stands there instead.
 */

// ----------[ Setup ]----------

const LABELS: Record<DetailsPlace, string> = {
    beside: translate("core.frontend.reader.details_menu.beside"),
    top: translate("core.frontend.reader.details_menu.top"),
    hidden: translate("core.frontend.reader.details_menu.hidden"),
};

// ----------[ State ]----------

const probe = useTemplateRef<HTMLElement>("probe");
const hasRoom = ref(true);

// ----------[ Composables ]----------

const place = useDetailsPlace();

// ----------[ Computed ]----------

const offered = computed(() => DETAILS_PLACES.filter((option) => hasRoom.value || option !== "beside"));
const shown = computed<DetailsPlace>(() => (!hasRoom.value && place.value === "beside" ? "top" : place.value));

// ----------[ Methods ]----------

function lookForRoom(): void {
    hasRoom.value = (probe.value?.getClientRects().length ?? 0) > 0;
}

async function choose(chosen: DetailsPlace, event: MouseEvent): Promise<void> {
    const reader = (event.currentTarget as HTMLElement).closest("[data-reader]");

    if (chosen !== shown.value) chooseDetailsPlace(chosen);
    await nextTick();
    shownButtonIn(reader)?.focus();
}

function shownButtonIn(reader: Element | null): HTMLElement | undefined {
    const buttons = reader?.querySelectorAll<HTMLElement>('[data-details-menu] [aria-haspopup="menu"]') ?? [];

    return [...buttons].find((button) => button.getClientRects().length > 0);
}
</script>

<template>
    <Menu
        :label="translate('core.frontend.words.details')"
        :keeps-mounted="false"
        data-details-menu
        @opened="lookForRoom"
    >
        <template #trigger>
            <Icon name="layout" :size="14" />
            <span ref="probe" class="absolute hidden @3xl:block" aria-hidden="true" data-column-room />
        </template>
        <template #header>
            <p class="m-0 px-3.5 pt-2 text-small text-text-3" aria-hidden="true">
                {{ translate("core.frontend.words.details") }}
            </p>
        </template>
        <template v-for="option in offered" :key="option">
            <MenuItem radio :checked="option === shown" :data-details-place="option" @click="choose(option, $event)">
                {{ LABELS[option] }}
            </MenuItem>
        </template>
    </Menu>
</template>
