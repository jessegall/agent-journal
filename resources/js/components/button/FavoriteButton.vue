<script setup lang="ts">
import { router, useHttp } from "@inertiajs/vue3";
import { computed, nextTick, onBeforeUnmount, ref } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";

/**
 * The star of an item in a list: filled for a favorite, and open while the item is pointed at or holds the focus. A press
 * shows at once and is sent after a moment, or when the page is left, so a second press in that moment sends nothing. One
 * made while another is on its way is sent after it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    isFavorite: boolean;
    href: string;
    subject: string;
}>();

const PAUSE = 400;
const QUIETLY = { async: true, showProgress: false, preserveState: true, preserveScroll: true, only: ["results"] };

// ----------[ State ]----------

const chosen = ref<boolean | null>(null);
const announced = ref("");
let timer: ReturnType<typeof setTimeout> | undefined;
let isSending = false;

// ----------[ Composables ]----------

const leaving = useHttp({});

// ----------[ Computed ]----------

const isOn = computed(() => chosen.value ?? props.isFavorite);

const label = computed(() => {
    const values = { subject: props.subject };

    return isOn.value
        ? translate("core.frontend.button.favorite_button.remove_subject", values)
        : translate("core.frontend.button.favorite_button.add_subject", values);
});

const tooltip = computed(() =>
    isOn.value
        ? translate("core.frontend.button.favorite_button.remove")
        : translate("core.frontend.button.favorite_button.add"),
);

// ----------[ Lifecycle ]----------

onBeforeUnmount(leave);

// ----------[ Methods ]----------

function press(): void {
    chosen.value = !isOn.value;
    announced.value = chosen.value
        ? translate("core.frontend.button.favorite_button.added")
        : translate("core.frontend.button.favorite_button.removed");
    clearTimeout(timer);
    timer = setTimeout(send, PAUSE);
}

function send(): void {
    timer = undefined;

    if (isSending) return;

    if (!isChanged()) return finish();

    const sent = chosen.value;

    isSending = true;
    router.post(props.href, {}, { ...QUIETLY, onFinish: () => void settle(sent) });
}

async function settle(sent: boolean | null): Promise<void> {
    await nextTick();
    isSending = false;

    if (timer !== undefined) return;
    if (chosen.value !== sent) return send();

    finish();
}

function finish(): void {
    chosen.value = null;
    announced.value = "";
}

function isChanged(): boolean {
    return chosen.value !== null && chosen.value !== props.isFavorite;
}

function leave(): void {
    clearTimeout(timer);

    if (!isSending && isChanged()) void leaving.post(props.href);
}
</script>

<template>
    <span class="flex">
        <IconButton
            :icon="isOn ? 'star-filled' : 'star'"
            size="lg"
            round
            :strong="isOn"
            :label="label"
            :tooltip-text="tooltip"
            :class="{
                'opacity-0 group-focus-within/item:opacity-100 group-hover/item:opacity-100 pointer-coarse:hidden':
                    !isOn,
            }"
            :data-favorite-button="isOn ? 'on' : 'off'"
            @click="press"
        />
        <span class="sr-only" role="status">{{ announced }}</span>
    </span>
</template>
