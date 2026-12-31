<script setup lang="ts">
import FloatingDockCards from "../components/dock/FloatingDockCards.vue";
import OpenChats from "../components/open/OpenChats.vue";
import { useFullScreen } from "@shared/fullScreen";

/**
 * Chat's part of the frame around every page: the docked cards this tab floats as windows, and the chats it keeps open,
 * which are out of sight in full screen.
 */

// ----------[ Composables ]----------

const { isFullScreen } = useFullScreen();
</script>

<template>
    <FloatingDockCards />
    <div v-show="!isFullScreen" class="contents" data-open-chats-frame>
        <OpenChats />
    </div>
</template>
