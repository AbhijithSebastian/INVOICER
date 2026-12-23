<template>
  <div class="pt-3 mt-3 border-t border-line-light col-span-full">
    <div v-if="entries.length > 0" class="flex flex-col gap-2 mb-2.5">
      <div
        v-for="(entry, idx) in entries"
        :key="idx"
        class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)_auto] items-center gap-2"
      >
        <BaseInput
          :model-value="entry.label"
          :placeholder="$t('document_form.extra_field_label_placeholder')"
          :content-loading="isLoading"
          @update:model-value="updateEntry(idx, 'label', String($event ?? ''))"
        />
        <BaseInput
          :model-value="entry.value"
          :placeholder="$t('document_form.extra_field_value_placeholder')"
          :content-loading="isLoading"
          @update:model-value="updateEntry(idx, 'value', String($event ?? ''))"
        />
        <BaseIconButton
          icon="TrashIcon"
          :label="$t('document_form.remove_extra_field')"
          size="sm"
          tone="danger"
          @click="removeEntry(idx)"
        />
      </div>
    </div>

    <button
      type="button"
      class="inline-flex items-center gap-1.5 text-xs font-medium transition-colors rounded-md text-primary-600 hover:underline"
      :disabled="isLoading"
      @click="addEntry"
    >
      <BaseIcon name="PlusIcon" class="w-4 h-4" />
      {{ $t('document_form.add_extra_field') }}
    </button>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type {
  SectionExtraField,
  SectionExtraFieldKey,
  SectionExtraFieldsMap,
} from '../../../types/domain/invoice'
import type { DocumentFormData } from './use-document-calculations'

interface Props {
  store: any
  storeProp: string
  section: SectionExtraFieldKey
  isLoading?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  isLoading: false,
})

const formData = computed<DocumentFormData>(() => {
  return props.store[props.storeProp] as DocumentFormData
})

const entries = computed<SectionExtraField[]>(() => {
  const map = formData.value.section_extra_fields
  if (!map || !Array.isArray(map[props.section])) {
    return []
  }
  return map[props.section] as SectionExtraField[]
})

function ensureSectionArray(): SectionExtraField[] {
  if (!formData.value.section_extra_fields || typeof formData.value.section_extra_fields !== 'object') {
    formData.value.section_extra_fields = {} as SectionExtraFieldsMap
  }
  const map = formData.value.section_extra_fields as SectionExtraFieldsMap
  if (!Array.isArray(map[props.section])) {
    map[props.section] = []
  }
  return map[props.section] as SectionExtraField[]
}

function addEntry(): void {
  const list = ensureSectionArray()
  list.push({ label: '', value: '' })
}

function updateEntry(index: number, key: 'label' | 'value', val: string): void {
  const list = ensureSectionArray()
  if (list[index]) {
    list[index][key] = val
  }
}

function removeEntry(index: number): void {
  const map = formData.value.section_extra_fields as SectionExtraFieldsMap | null | undefined
  if (!map || !Array.isArray(map[props.section])) {
    return
  }
  map[props.section]!.splice(index, 1)
  if (map[props.section]!.length === 0) {
    delete map[props.section]
  }
}
</script>
