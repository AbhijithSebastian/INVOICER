<script setup lang="ts">
import { computed } from 'vue'
import LogoTile from './LogoTile.vue'

/**
 * The INVOICER lockup: the mark in its tile, then the wordmark.
 *
 * The wordmark takes its colour from the surrounding text colour (a
 * text-heading class, say). `lightColor` still sets it directly for callers
 * that pass one; `darkColor` is kept for compatibility and unused.
 */
interface Props {
  darkColor?: string
  lightColor?: string
}

const props = withDefaults(defineProps<Props>(), {
  darkColor: undefined,
  lightColor: undefined,
})

const style = computed(() => (props.lightColor ? { color: props.lightColor } : undefined))
</script>

<template>
  <svg
    viewBox="0 0 214 48"
    xmlns="http://www.w3.org/2000/svg"
    fill="none"
    :style="style"
    role="img"
    aria-label="INVOICER"
  >
    <LogoTile />
    <text
      x="62"
      y="35"
      fill="currentColor"
      font-family="Geologica, ui-sans-serif, system-ui, sans-serif"
      font-size="30"
      font-weight="600"
      letter-spacing="0.3"
    >
      INVOICER
    </text>
  </svg>
</template>
