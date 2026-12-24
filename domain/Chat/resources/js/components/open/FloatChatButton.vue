<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import { index } from "@/routes/chats";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { useOpenChats } from "../../composables/useOpenChats";

/**
 * On the page of a chat: Undock goes to the list of chats with this one open over it and every page after, and Dock
 * ends that.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chatKey: string;
}>();

const DOCK_LABEL = translate("chat.frontend.open_chat.dock");
const UNDOCK_LABEL = translate("chat.frontend.open_chat.undock");

// ----------[ Composables ]----------

const { isOpen, open, close } = useOpenChats();

// ----------[ Computed ]----------

const floats = computed(() => isOpen(props.chatKey));

// ----------[ Methods ]----------

function toggle(): void {
    if (floats.value) return close(props.chatKey);

    open(props.chatKey);
    router.visit(index.url());
}
</script>

<template>
    <SecondaryButton size="small" class="max-[760px]:hidden" data-float-chat @click="toggle">
        <Icon :name="floats ? 'dock' : 'float'" size="md" />
        {{ floats ? DOCK_LABEL : UNDOCK_LABEL }}
    </SecondaryButton>
</template>
