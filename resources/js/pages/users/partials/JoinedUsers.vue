<script setup lang="ts">
import { translate } from "@shared/translate";
import type { UserItemData } from "@/generated/types/core";
import InviteUsers from "./InviteUsers.vue";
import UserCard from "./UserCard.vue";

/**
 * A card for each user who can sign in. The only one finds an invitation to add someone beside their own.
 */

// ----------[ Setup ]----------

defineProps<{
    users: readonly UserItemData[];
    isAlone: boolean;
}>();

const emit = defineEmits<{
    add: [];
}>();
</script>

<template>
    <section class="flex flex-col gap-3">
        <template v-if="!isAlone">
            <h2 class="m-0 text-body font-semibold text-text">
                {{ translate("core.frontend.users.can_sign_in") }}
            </h2>
        </template>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-[repeat(auto-fill,minmax(300px,1fr))]">
            <template v-for="(user, index) in users" :key="user.id">
                <UserCard class="rise-in" :style="{ '--rise-step': Math.min(index, 6) }" :user="user" />
            </template>
            <template v-if="isAlone">
                <InviteUsers class="rise-in" :style="{ '--rise-step': 1 }" @add="emit('add')" />
            </template>
        </div>
    </section>
</template>
