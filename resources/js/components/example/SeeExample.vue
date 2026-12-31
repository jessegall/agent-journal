<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * The quiet way from an empty page to its example. A list page shows it by itself; any other page places it in its own
 * empty state.
 */

// ----------[ Setup ]----------

defineProps<{
    href: string;
}>();
</script>

<template>
    <GhostButton :href="href" data-see-example>
        <Icon name="eye" :size="13" class="shrink-0" />
        {{ translate("core.frontend.example.see") }}
    </GhostButton>
</template>
