<script setup lang="ts">
import Button from "@library/Button";
import Icon from "@library/Icon";
import type { IconName } from "@library/Icon";

/**
 * One of a message's hover controls, such as React or Reply: an icon and a word with no border and no fill, as the
 * design draws them on the message's name line.
 */
defineProps<{ icon?: IconName }>();
</script>

<template>
    <Button variant="word">
        <template v-if="icon !== undefined" #icon>
            <Icon :name="icon" :size="14" />
        </template>
        <slot />
    </Button>
</template>
