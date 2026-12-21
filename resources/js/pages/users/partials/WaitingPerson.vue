<script setup lang="ts">
import type { UserItemData } from "@/generated/types/core";
import JoinLink from "./JoinLink.vue";
import PersonFace from "./PersonFace.vue";
import PersonMenu from "./PersonMenu.vue";

/**
 * Someone who was added and has not joined yet, with the link they join with in sight.
 */

// ----------[ Setup ]----------

defineProps<{
    user: UserItemData;
    isMarked: boolean;
}>();
</script>

<template>
    <li
        class="relative flex flex-col gap-3 rounded-card border bg-raised p-3.5 transition-colors duration-500 sm:flex-row sm:items-center"
        :class="isMarked ? 'border-text-3' : 'border-border'"
        data-user
        data-waiting
    >
        <div class="flex min-w-0 flex-1 items-center gap-3 pr-9 sm:pr-0">
            <PersonFace :user="user" />
            <div class="min-w-0">
                <h3 class="m-0 truncate text-empty font-semibold text-text">{{ user.name }}</h3>
                <p class="m-0 truncate text-small text-text-3">{{ user.email }}</p>
            </div>
        </div>
        <template v-if="user.joinHref">
            <JoinLink class="sm:max-w-140" :href="user.joinHref" :name="user.name" />
        </template>
        <div class="absolute top-3 right-3 sm:static">
            <PersonMenu :user="user" />
        </div>
    </li>
</template>
