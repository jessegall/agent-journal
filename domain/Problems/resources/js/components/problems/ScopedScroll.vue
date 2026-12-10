<script setup lang="ts">
import { InfiniteScroll } from "@inertiajs/vue3";
import type { RequestPayload } from "@inertiajs/core";

/**
 * Inertia's infinite scroll over one prop that sends its typed partition as native params on every continuation, so
 * a further page continues the list on screen and never another filter's.
 */
defineProps<{ data: string; params: RequestPayload }>();
</script>

<template>
    <InfiniteScroll :data="data" :params="{ data: params }" only-next preserve-url>
        <template v-for="(_, name) in $slots" #[name]="slotProps">
            <slot :name="name" v-bind="slotProps ?? {}" />
        </template>
    </InfiniteScroll>
</template>
