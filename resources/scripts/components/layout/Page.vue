<template>
  <!--
    One vertical rhythm for every page: the header, filters, tabs and content
    are spaced by the gap, so pages don't add margins of their own between them.
  -->
  <div class="flex flex-col flex-1 w-full max-w-7xl mx-auto gap-5 px-4 pt-5 pb-12 md:gap-7 md:px-8 md:pt-7 lg:px-10">
    <slot />
  </div>
</template>

<script setup lang="ts">
</script>
