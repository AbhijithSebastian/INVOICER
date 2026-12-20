<template>
  <section class="rounded-xl border border-line-default bg-surface p-5 sm:p-6">
    <header>
      <h3 class="text-base font-semibold tracking-tight text-heading">
        Authorized Signatories
      </h3>
      <p class="mt-1 max-w-2xl text-sm text-muted">
        Upload the signature and seal for the signatory that appears on invoices.
        Only the enabled signatory is used when an invoice is rendered.
      </p>
    </header>

    <div v-if="active" class="mt-5 border border-line-light rounded-lg bg-surface-secondary p-5">
      <div class="flex items-center justify-between gap-2">
        <h4 class="text-sm font-semibold text-heading">Active signatory on invoices</h4>
        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium text-white" style="background-color: var(--color-status-green);color: var(--color-text-on-green);">
          Enabled
        </span>
      </div>

      <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
          <label for="signatory-name" class="mb-1.5 block text-xs font-medium text-body">Name</label>
          <input
            id="signatory-name"
            v-model="displayName"
            type="text"
            maxlength="80"
            class="w-full rounded-lg px-3 py-2 text-sm text-heading focus:outline-none"
          >
        </div>
        <div>
          <label for="signatory-designation" class="mb-1.5 block text-xs font-medium text-body">Designation</label>
          <input
            id="signatory-designation"
            v-model="displayDesignation"
            type="text"
            maxlength="120"
            class="w-full rounded-lg px-3 py-2 text-sm text-heading focus:outline-none"
          >
        </div>
      </div>

      <div class="mt-4 flex items-center gap-4">
        <label class="inline-flex items-center gap-2 rounded-md border border-line-default bg-surface p-2 cursor-pointer">
          <input v-model="showSignature" type="checkbox" class="h-4 w-4">
          <span class="text-sm text-body">Show signature</span>
        </label>
        <label class="inline-flex items-center gap-2 rounded-md border border-line-default bg-surface p-2 cursor-pointer">
          <input v-model="showSeal" type="checkbox" class="h-4 w-4">
          <span class="text-sm text-body">Show seal</span>
        </label>
      </div>

      <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
          <label for="signatory-signature-file" class="mb-1.5 block text-xs font-medium text-body">Signature</label>
          <div v-if="active.signature" class="relative">
            <img
              :src="imageSrc(active.signature)"
              alt="Signature preview"
              class="max-h-28 w-full rounded border border-line-default object-contain bg-surface"
            >
            <button
              type="button"
              class="absolute -top-2 -right-2 rounded-full border border-line-default bg-surface px-2 py-0.5 text-xs font-medium text-danger hover:bg-hover"
              @click="removeSignature"
            >
              Remove
            </button>
          </div>
          <div v-else class="rounded-lg border border-dashed border-line-default bg-surface-secondary p-4 text-center">
            <span class="text-xs text-muted">No signature uploaded</span>
          </div>
          <input
            id="signatory-signature-file"
            ref="signatureInput"
            type="file"
            accept=".png,.jpg,.jpeg,.webp,.svg"
            class="mt-2 w-full rounded-lg px-3 py-1.5 text-sm text-body file:me-3 file:rounded-md file:border-0 file:bg-surface-secondary file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-body hover:file:bg-hover"
            @change="onSignatureChange"
          >
        </div>

        <div>
          <label for="signatory-seal-file" class="mb-1.5 block text-xs font-medium text-body">Seal / Stamp</label>
          <div v-if="active.seal" class="relative">
            <img
              :src="imageSrc(active.seal)"
              alt="Seal preview"
              class="max-h-28 w-full rounded border border-line-default object-contain bg-surface"
            >
            <button
              type="button"
              class="absolute -top-2 -right-2 rounded-full border border-line-default bg-surface px-2 py-0.5 text-xs font-medium text-danger hover:bg-hover"
              @click="removeSeal"
            >
              Remove
            </button>
          </div>
          <div v-else class="rounded-lg border border-dashed border-line-default bg-surface-secondary p-4 text-center">
            <span class="text-xs text-muted">No seal uploaded</span>
          </div>
          <input
            id="signatory-seal-file"
            ref="sealInput"
            type="file"
            accept=".png,.jpg,.jpeg,.webp,.svg"
            class="mt-2 w-full rounded-lg px-3 py-1.5 text-sm text-body file:me-3 file:rounded-md file:border-0 file:bg-surface-secondary file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-body hover:file:bg-hover"
            @change="onSealChange"
          >
        </div>
      </div>

      <div class="mt-5 flex items-center gap-3">
        <button
          type="button"
          :disabled="saving"
          class="inline-flex h-9 w-full items-center justify-center rounded-lg bg-primary-600 px-4 text-sm font-medium text-white transition-colors hover:bg-primary-700 disabled:opacity-50"
          @click="save"
        >
          {{ saving ? 'Saving...' : 'Save Signatory' }}
        </button>
        <button
          type="button"
          :disabled="saving"
          class="inline-flex h-9 rounded-lg border border-line-default bg-surface px-4 text-sm font-medium text-body transition-colors hover:bg-hover sm:w-auto"
          @click="setEnabled(active.id, false)"
        >
          Disable
        </button>
        <button
          type="button"
          :disabled="saving"
          class="inline-flex h-9 rounded-lg border border-line-default bg-surface px-4 text-sm font-medium text-danger transition-colors hover:bg-hover sm:w-auto"
          @click="deleteSignatory(active.id)"
        >
          Delete
        </button>
      </div>
    </div>

    <div v-else class="mt-5 border border-dashed border-line-default bg-surface-secondary rounded-lg p-5 text-center">
      <p class="text-sm text-muted">No signatory is enabled yet.</p>
    </div>

    <form
      v-if="creating"
      class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-4 sm:items-end"
      @submit.prevent="create"
    >
      <div>
        <label for="new-signatory-name" class="mb-1.5 block text-xs font-medium text-body">Signatory Name</label>
        <input
          id="new-signatory-name"
          v-model="draft.name"
          type="text"
          maxlength="80"
          required
          placeholder="e.g. Fr. Principal / Director"
          class="w-full rounded-lg px-3 py-2 text-sm text-heading placeholder:text-subtle focus:outline-none"
        >
      </div>
      <div>
        <label for="new-signatory-signature" class="mb-1.5 block text-xs font-medium text-body">Signature Image (PNG/JPG/WebP/SVG)</label>
        <input
          id="new-signatory-signature"
          ref="createSignatureInput"
          type="file"
          accept=".png,.jpg,.jpeg,.webp,.svg"
          required
          class="w-full rounded-lg px-3 py-1.5 text-sm text-body file:me-3 file:rounded-md file:border-0 file:bg-surface-secondary file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-body hover:file:bg-hover"
          @change="onCreateSignatureChange"
        >
      </div>
      <div>
        <label for="new-signatory-seal" class="mb-1.5 block text-xs font-medium text-body">Seal / Stamp Image (optional)</label>
        <input
          id="new-signatory-seal"
          ref="createSealInput"
          type="file"
          accept=".png,.jpg,.jpeg,.webp,.svg"
          class="w-full rounded-lg px-3 py-1.5 text-sm text-body file:me-3 file:rounded-md file:border-0 file:bg-surface-secondary file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-body hover:file:bg-hover"
          @change="onCreateSealChange"
        >
      </div>
      <div>
        <button
          type="submit"
          :disabled="saving"
          class="inline-flex h-9 w-full items-center justify-center rounded-lg bg-primary-600 px-4 text-sm font-medium text-white transition-colors hover:bg-primary-700 disabled:opacity-50 sm:w-auto"
        >
          {{ saving ? 'Creating...' : 'Add Signatory' }}
        </button>
      </div>
    </form>

    <div class="mt-5">
      <div class="flex items-center justify-between gap-2">
        <h4 class="text-sm font-semibold text-heading">All signatories</h4>
        <button
          type="button"
          class="inline-flex h-8 items-center justify-center rounded-lg border border-line-default bg-surface px-3 text-xs font-medium text-body transition-colors hover:bg-hover"
          @click="toggleCreate"
        >
          {{ creating ? 'Cancel' : 'Add Signatory' }}
        </button>
      </div>
      <ul v-if="signatories.length" class="mt-3 divide-y divide-line-default rounded-lg border border-line-default bg-surface">
        <li v-for="item in signatories" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5">
          <div class="text-sm">
            <span class="font-medium text-heading">{{ item.name }}</span>
            <span v-if="item.designation" class="text-muted"> / {{ item.designation }}</span>
            <span v-if="item.enabled" class="ms-2 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium text-white" style="background-color: var(--color-status-green);color: var(--color-text-on-green);">Enabled</span>
          </div>
          <div class="flex items-center gap-2">
            <button
              v-if="! item.enabled"
              type="button"
              class="inline-flex h-8 items-center justify-center rounded-lg border border-line-default bg-surface px-3 text-xs font-medium text-body transition-colors hover:bg-hover"
              @click="setEnabled(item.id, true)"
            >
              Make active
            </button>
            <button
              type="button"
              class="inline-flex h-8 items-center justify-center rounded-lg border border-line-default bg-surface px-3 text-xs font-medium text-danger transition-colors hover:bg-hover"
              @click="deleteSignatory(item.id)"
            >
              Delete
            </button>
          </div>
        </li>
      </ul>
      <p v-else class="mt-3 text-xs text-muted">No signatories yet.</p>
    </div>
  </section>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { client as apiClient } from '@/scripts/api/client'

interface SignatoryItem {
  id: string
  name: string
  designation?: string
  signature?: string | null
  seal?: string | null
  enabled?: boolean
  show_signature?: boolean
  show_seal?: boolean
}

const active = ref<SignatoryItem | null>(null)
const signatories = ref<SignatoryItem[]>([])
const creating = ref(false)
const saving = ref(false)

const displayName = ref('')
const displayDesignation = ref('')
const showSignature = ref(true)
const showSeal = ref(false)

const draft = ref({
  name: '',
  signatureFile: null as File | null,
})
const sealFile = ref<File | null>(null)
const createSealFile = ref<File | null>(null)

const signatureInput = ref<HTMLInputElement | null>(null)
const sealInput = ref<HTMLInputElement | null>(null)
const createSignatureInput = ref<HTMLInputElement | null>(null)
const createSealInput = ref<HTMLInputElement | null>(null)

function endpoint(id: string): string
{
  return '/api/v1/admin/signatories/' + encodeURIComponent(id)
}

function imageSrc(relative: string | undefined | null): string
{
  if (! relative) return ''
  if (relative.startsWith('data:')) return relative
  return '/storage/' + relative.replace(/^\/+/, '')
}

function fields(values: Record<string, string>): FormData
{
  const form = new FormData()
  Object.entries(values).forEach(([key, value]) => form.append(key, value))
  return form
}

async function patchSignatory(id: string, form: FormData): Promise<void>
{
  await apiClient.patch(endpoint(id), form)
}

async function request(action: () => Promise<unknown>): Promise<void>
{
  saving.value = true
  try {
    await action()
    await refresh()
  } finally {
    saving.value = false
  }
}

async function loadActive(): Promise<void>
{
  try {
    const { data } = await apiClient.get('/api/v1/admin/signatories/active')
    active.value = data.signatory ?? null
    displayName.value = active.value?.name ?? ''
    displayDesignation.value = active.value?.designation ?? ''
    showSignature.value = active.value?.show_signature ?? true
    showSeal.value = active.value?.show_seal ?? false
  } catch {
    active.value = null
  }
}

async function loadAll(): Promise<void>
{
  try {
    const { data } = await apiClient.get('/api/v1/admin/signatories')
    signatories.value = data.signatories ?? []
  } catch {
    signatories.value = []
  }
}

async function refresh(): Promise<void>
{
  await Promise.all([loadActive(), loadAll()])
}

function onSignatureChange(e: Event): void
{
  draft.value.signatureFile = (e.target as HTMLInputElement).files?.[0] ?? null
}

function onSealChange(e: Event): void
{
  sealFile.value = (e.target as HTMLInputElement).files?.[0] ?? null
}

function onCreateSignatureChange(e: Event): void
{
  draft.value.signatureFile = (e.target as HTMLInputElement).files?.[0] ?? null
}

function onCreateSealChange(e: Event): void
{
  createSealFile.value = (e.target as HTMLInputElement).files?.[0] ?? null
}

async function removeSignature(): Promise<void>
{
  draft.value.signatureFile = null
  if (signatureInput.value) signatureInput.value.value = ''
  const current = active.value
  if (! current?.signature) return
  await request(() => patchSignatory(current.id, fields({ remove_signature: '1' })))
}

async function removeSeal(): Promise<void>
{
  sealFile.value = null
  if (sealInput.value) sealInput.value.value = ''
  const current = active.value
  if (! current?.seal) return
  await request(() => patchSignatory(current.id, fields({ remove_seal: '1' })))
}

async function setEnabled(id: string, enabled: boolean): Promise<void>
{
  await request(() => patchSignatory(id, fields({ enabled: enabled ? '1' : '0' })))
}

async function deleteSignatory(id: string): Promise<void>
{
  await request(() => apiClient.delete(endpoint(id)))
}

async function save(): Promise<void>
{
  const current = active.value
  if (! current) return
  const form = new FormData()
  form.append('name', displayName.value)
  form.append('designation', displayDesignation.value ?? '')
  form.append('show_signature', showSignature.value ? '1' : '0')
  form.append('show_seal', showSeal.value ? '1' : '0')
  form.append('enabled', current.enabled ? '1' : '0')
  if (draft.value.signatureFile) {
    form.append('signature', draft.value.signatureFile)
    draft.value.signatureFile = null
  }
  if (sealFile.value) {
    form.append('seal', sealFile.value)
    sealFile.value = null
  }
  await request(() => patchSignatory(current.id, form))
}

function resetDraft(): void
{
  draft.value = { name: '', signatureFile: null }
  createSealFile.value = null
  if (createSignatureInput.value) createSignatureInput.value.value = ''
  if (createSealInput.value) createSealInput.value.value = ''
}

function toggleCreate(): void
{
  creating.value = ! creating.value
  if (creating.value) resetDraft()
}

async function create(): Promise<void>
{
  const name = draft.value.name.trim()
  if (! name || ! draft.value.signatureFile) return
  const form = new FormData()
  form.append('name', name)
  form.append('signature', draft.value.signatureFile)
  if (createSealFile.value) form.append('seal', createSealFile.value)
  await request(async () => {
    await apiClient.post('/api/v1/admin/signatories', form)
    creating.value = false
    resetDraft()
  })
}

onMounted(refresh)
</script>
