<script setup lang="ts">
import type { StateLabelNode } from "@library/dockCards";
import Icon from "@library/Icon";
import Spinner from "@library/Spinner";
import SwitchCase from "@library/SwitchCase";
import ToneLabel from "@library/ToneLabel";

/**
 * A short state word in its tone, after its mark: a spinner while the work goes on, a check once it is done, an alert
 * when it failed.
 */
defineProps<{ node: StateLabelNode }>();
</script>

<template>
    <span class="inline-flex items-center gap-1.5">
        <SwitchCase :value="node.mark ?? 'none'">
            <template #busy><Spinner class="shrink-0" /></template>
            <template #done><Icon name="tick" :size="12" class="shrink-0 text-tone-good" /></template>
            <template #failed><Icon name="alert" :size="12" class="shrink-0 text-danger" /></template>
        </SwitchCase>
        <ToneLabel :text="node.text" :tone="node.tone" />
    </span>
</template>
