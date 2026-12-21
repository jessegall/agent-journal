<script setup lang="ts">
import Chip from "@components/display/Chip.vue";
import { translate } from "@shared/translate";
import type { UserItemData } from "@/generated/types/core";
import UserFace from "./UserFace.vue";
import CardFact from "@components/display/CardFact.vue";
import UserMenu from "./UserMenu.vue";

/**
 * Someone who can sign in: who they are, their role, what only they have and since when they take part.
 */

// ----------[ Setup ]----------

defineProps<{
    user: UserItemData;
}>();
</script>

<template>
    <article
        :id="`user-${user.id}`"
        class="flex min-w-0 flex-col gap-3.5 rounded-card border border-border bg-bg p-3.5"
        :aria-label="user.name"
        data-user
    >
        <header class="flex min-w-0 items-center gap-3">
            <UserFace :user="user" />
            <div class="min-w-0 flex-1">
                <div class="flex min-w-0 items-center gap-1.5">
                    <h3 class="m-0 truncate text-empty font-semibold text-text">{{ user.name }}</h3>
                    <template v-if="user.isYou">
                        <Chip>{{ translate("core.frontend.users.you") }}</Chip>
                    </template>
                </div>
                <p class="m-0 truncate text-small text-text-3">{{ user.email }}</p>
            </div>
            <UserMenu class="flex-none self-start" :user="user" />
        </header>
        <div class="grid border-t border-line pt-2">
            <CardFact :label="translate('core.frontend.users.fact_role')">{{ user.role }}</CardFact>
            <CardFact :label="translate('core.frontend.users.fact_owns')">
                {{ user.belongings ?? translate("core.frontend.users.nothing") }}
            </CardFact>
            <CardFact :label="translate('core.frontend.users.fact_joined')">{{ user.joinedOn }}</CardFact>
        </div>
    </article>
</template>
