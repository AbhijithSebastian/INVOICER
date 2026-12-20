<template>
  <section class="rounded-xl border border-line-default bg-surface p-5 sm:p-6">
    <header>
      <h3 class="text-base font-semibold tracking-tight text-heading">
        Authorized Signatories
      </h3>
      <p class="mt-1 max-w-2xl text-sm text-muted">
        Upload signature images for authorized signatories to switch between them on invoices.
      </p>
    </header>

    <form
      class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3 sm:items-end"
      @submit.prevent="uploadSignatory"
    >
      <div>
        <label class="mb-1.5 block text-xs font-medium text-body">Signatory Name</label>
        <input
          v-model="name"
          type="text"
          maxlength="80"
          required
          placeholder="e.g. Fr. Principal / Director"
          class="w-full rounded-lg px-3 py-2 text-sm text-heading placeholder:text-subtle focus:outline-none"
        >
      </div>

      <div>
        <label class="mb-1.5 block text-xs font-medium text-body">
          Signature Image (PNG/JPG/WebP)
        </label>
        <input
          ref="fileInput"
          type="file"
          accept=".png,.jpg,.jpeg,.webp"
          required
          class="w-full rounded-lg px-3 py-1.5 text-sm text-body file:me-3 file:rounded-md file:border-0 file:bg-surface-secondary file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-body hover:file:bg-hover"
          @change="onFileChange"
        >
      </div>

      <div>
        <button
          type="submit"
          :disabled="uploading"
          class="inline-flex h-9 w-full items-center justify-center rounded-lg bg-primary-600 px-4 text-sm font-medium text-white transition-colors hover:bg-primary-700 disabled:opacity-50 sm:w-auto"
        >
          {{ uploading ? 'Saving...' : 'Add Signatory' }}
        </button>
      </div>
    </form>

    <div v-if="signatories.length" class="mt-7 border-t border-line-light pt-5">
      <div class="flex items-center justify-between gap-3">
        <h4 class="text-sm font-semibold text-heading">Saved Signatories</h4>
        <span class="text-xs text-muted">{{ signatories.length }} total</span>
      </div>

      <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <div
          v-for="sig in signatories"
          :key="sig.id"
          class="flex items-center justify-between gap-3 rounded-lg border border-line-default bg-surface-secondary px-4 py-3"
        >
          <div class="min-w-0 truncate text-sm font-medium text-heading">
            {{ sig.name }}
          </div>
          <button
            type="button"
            class="shrink-0 rounded-md px-2.5 py-1.5 text-xs font-medium text-danger transition-colors hover:bg-hover"
            @click="deleteSignatory(sig.id)"
          >
            Delete
          </button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { client as apiClient } from '@/scripts/api/client'

interface SignatoryItem {
  id: string
  name: string
  image_path: string
}

const signatories = ref<SignatoryItem[]>([])
const name = ref('')
const selectedFile = ref<File | null>(null)
const fileInput = ref<HTMLInputElement | null>(null)
const uploading = ref(false)

async function loadSignatories() {
  const { data } = await apiClient.get('/api/v1/admin/signatories')
  signatories.value = data.signatories ?? []
}

function onFileChange(e: Event) {
  const target = e.target as HTMLInputElement
  selectedFile.value = target.files?.[0] ?? null
}

async function uploadSignatory() {
  if (!selectedFile.value || !name.value.trim()) return
  uploading.value = true
  try {
    const formData = new FormData()
    formData.append('name', name.value.trim())
    formData.append('signature', selectedFile.value)
    await apiClient.post('/api/v1/admin/signatories', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    name.value = ''
    selectedFile.value = null
    if (fileInput.value) fileInput.value.value = ''
    await loadSignatories()
  } finally {
    uploading.value = false
  }
}

async function deleteSignatory(id: string) {
  await apiClient.delete(`/api/v1/admin/signatories/${encodeURIComponent(id)}`)
  await loadSignatories()
}

onMounted(loadSignatories)
</script>
