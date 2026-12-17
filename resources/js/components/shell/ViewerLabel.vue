<script setup lang="ts">
import NameBlock from "@components/text/NameBlock.vue";
import ViewerAvatar from "@components/shell/ViewerAvatar.vue";
import Icon from "@components/icon/Icon.vue";
import { useViewer } from "@/composables/useViewer";

/**
 * The avatar of the signed-in actor, with the name and, when it differs from the name, the role beside it where there is
 * room.
 */

// ----------[ Setup ]----------

defineProps<{
    isMini?: boolean;
}>();

// ----------[ Composables ]----------

const { name, roleLine } = useViewer();
</script>

<template>
    <ViewerAvatar />
    <template v-if="!isMini">
        <NameBlock tight>
            <template #title>{{ name }}</template>
            <template v-if="roleLine" #subline>{{ roleLine }}</template>
        </NameBlock>
        <Icon name="account-caret" :size="14" />
    </template>
</template>
