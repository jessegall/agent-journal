<script setup lang="ts">
import type { ArtifactSharingData } from "@generated/types/artifacts";
import { dateTimeWithOffset } from "@shared/format";
import { translate } from "@shared/translate";

/** Shows the version, address, end and owner of a shared link. */

// ----------[ Setup ]----------

defineProps<{
    link: NonNullable<ArtifactSharingData["link"]>;
}>();
</script>

<template>
    <p class="m-0 text-text">
        {{ translate("artifacts.frontend.review.link_shows", { version: link.version }) }}
    </p>
    <p class="m-0 wrap-anywhere text-text-2" data-link-origin>{{ link.origin }}</p>
    <p class="m-0 text-text-2" data-link-ends>
        {{
            link.endsAt
                ? translate("artifacts.frontend.review.link_ends", { date: dateTimeWithOffset(link.endsAt) })
                : translate("artifacts.frontend.review.never_ends")
        }}
    </p>
    <p class="m-0 text-text-2" data-link-shared-by>
        {{ translate("artifacts.frontend.review.made_by", { name: link.sharedBy }) }}
    </p>
    <template v-if="link.asksPassword">
        <p class="m-0 text-text-2" data-link-asks-password>
            {{ translate("artifacts.frontend.review.asks_password") }}
        </p>
    </template>
    <template v-if="link.isTemporary">
        <p class="m-0 text-text-2" data-link-temporary>{{ translate("artifacts.frontend.review.temporary") }}</p>
    </template>
    <template v-if="link.isPaused">
        <p class="m-0 text-tone-warn" data-link-paused>{{ translate("artifacts.frontend.review.paused") }}</p>
    </template>
</template>
