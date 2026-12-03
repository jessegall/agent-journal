<script setup lang="ts">
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import { dateTime } from "@shared/format";
import type { ShareDetailsView } from "@shared/CoreTypes";

/**
 * A share's own tab: its state, the record type, its gateway, when it expires, and the records it holds.
 */
defineProps<{ details: ShareDetailsView }>();
</script>

<template>
    <section class="flex flex-col gap-3" aria-label="Share details" data-share-details>
        <FactList>
            <FactItem term="State">{{ details.state }}</FactItem>
            <FactItem term="Record">{{ details.recordType }}</FactItem>
            <FactItem term="Gateway">{{ details.gateway ?? "None yet" }}</FactItem>
            <FactItem term="Expires"
                ><time :datetime="details.expires">{{ dateTime(details.expires) }}</time></FactItem
            >
        </FactList>
        <template v-if="details.members.length === 0"
            ><p class="text-text-3">No linked record is shared with it.</p></template
        >
        <template v-else>
            <ul class="flex flex-col gap-1">
                <template v-for="member in details.members" :key="member.targetId"
                    ><li>{{ member.targetType }}</li></template
                >
            </ul>
        </template>
    </section>
</template>
