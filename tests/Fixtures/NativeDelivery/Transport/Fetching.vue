<script setup lang="ts">
const send = window.fetch;
function challenge(): void {
    void send("/sign-in/challenge");
}
</script>
