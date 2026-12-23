<template>
  <section class="rounded-xl border border-line-default bg-surface p-5 sm:p-6">
    <header>
      <h3 class="text-base font-semibold tracking-tight text-heading">
        {{ $t('signatory_manager.title') }}
      </h3>
      <p class="mt-1 max-w-2xl text-sm text-muted">
        {{ $t('signatory_manager.description') }}
      </p>
    </header>

    <p v-if="errorMsg" class="mt-4 rounded-lg border border-line-default bg-surface-secondary px-3 py-2 text-xs font-medium text-danger">
      {{ errorMsg }}
    </p>
    <p v-if="successMsg" class="mt-4 rounded-lg border border-line-default bg-surface-secondary px-3 py-2 text-xs font-medium text-heading">
      {{ successMsg }}
    </p>

    <div v-if="active" class="mt-5 border border-line-light rounded-lg bg-surface-secondary p-5">
      <div class="flex items-center justify-between gap-2">
        <h4 class="text-sm font-semibold text-heading">{{ $t('signatory_manager.active_title') }}</h4>
        <span class="inline-flex items-center rounded-full bg-status-green px-2 py-0.5 text-xs font-medium text-white">
          {{ $t('signatory_manager.enabled') }}
        </span>
      </div>

      <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
          <label for="signatory-name" class="mb-1.5 block text-xs font-medium text-body">{{ $t('signatory_manager.name') }}</label>
          <input
            id="signatory-name"
            v-model="displayName"
            type="text"
            maxlength="80"
            :disabled="saving"
            class="w-full rounded-lg px-3 py-2 text-sm text-heading focus:outline-none disabled:opacity-50"
          >
        </div>
        <div>
          <label for="signatory-designation" class="mb-1.5 block text-xs font-medium text-body">{{ $t('signatory_manager.designation') }}</label>
          <input
            id="signatory-designation"
            v-model="displayDesignation"
            type="text"
            maxlength="120"
            :disabled="saving"
            class="w-full rounded-lg px-3 py-2 text-sm text-heading focus:outline-none disabled:opacity-50"
          >
        </div>
      </div>

      <div class="mt-4 flex items-center gap-4">
        <label class="inline-flex items-center gap-2 rounded-md border border-line-default bg-surface p-2 cursor-pointer">
          <input v-model="showSignature" type="checkbox" class="h-4 w-4" :disabled="saving">
          <span class="text-sm text-body">{{ $t('signatory_manager.show_signature') }}</span>
        </label>
        <label class="inline-flex items-center gap-2 rounded-md border border-line-default bg-surface p-2 cursor-pointer">
          <input v-model="showSeal" type="checkbox" class="h-4 w-4" :disabled="saving">
          <span class="text-sm text-body">{{ $t('signatory_manager.show_seal') }}</span>
        </label>
      </div>

      <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
          <label for="signatory-signature-file" class="mb-1.5 block text-xs font-medium text-body">
            {{ active.signature || editSignaturePreview ? $t('signatory_manager.replace_signature') : $t('signatory_manager.upload_signature') }}
          </label>
          <div v-if="editSignaturePreview || active.signature" class="relative">
            <img
              :src="editSignaturePreview || imageSrc(active.signature)"
              :alt="$t('signatory_manager.signature_preview')"
              class="max-h-28 w-full rounded border border-line-default object-contain bg-surface p-1"
            >
            <button
              type="button"
              class="absolute -top-2 -right-2 rounded-full border border-line-default bg-surface px-2 py-0.5 text-xs font-medium text-danger hover:bg-hover"
              @click="removeSignature"
            >
              {{ $t('signatory_manager.remove') }}
            </button>
          </div>
          <div v-else class="rounded-lg border border-dashed border-line-default bg-surface-secondary p-4 text-center">
            <span class="text-xs text-muted">{{ $t('signatory_manager.no_signature') }}</span>
          </div>
          <input
            id="signatory-signature-file"
            ref="signatureInput"
            type="file"
            accept=".png,.jpg,.jpeg,.webp,.svg"
            class="mt-2 w-full rounded-lg px-3 py-1.5 text-sm text-body file:me-3 file:rounded-md file:border-0 file:bg-surface-secondary file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-body hover:file:bg-hover"
            :disabled="saving"
            @change="onSignatureChange"
          >
        </div>

        <div>
          <label for="signatory-seal-file" class="mb-1.5 block text-xs font-medium text-body">
            {{ active.seal || editSealPreview ? $t('signatory_manager.replace_seal') : $t('signatory_manager.upload_seal') }}
          </label>
          <div v-if="editSealPreview || active.seal" class="relative">
            <img
              :src="editSealPreview || imageSrc(active.seal)"
              :alt="$t('signatory_manager.seal_preview')"
              class="max-h-28 w-full rounded border border-line-default object-contain bg-surface p-1"
            >
            <button
              type="button"
              class="absolute -top-2 -right-2 rounded-full border border-line-default bg-surface px-2 py-0.5 text-xs font-medium text-danger hover:bg-hover"
              @click="removeSeal"
            >
              {{ $t('signatory_manager.remove') }}
            </button>
          </div>
          <div v-else class="rounded-lg border border-dashed border-line-default bg-surface-secondary p-4 text-center">
            <span class="text-xs text-muted">{{ $t('signatory_manager.no_seal') }}</span>
          </div>
          <input
            id="signatory-seal-file"
            ref="sealInput"
            type="file"
            accept=".png,.jpg,.jpeg,.webp,.svg"
            class="mt-2 w-full rounded-lg px-3 py-1.5 text-sm text-body file:me-3 file:rounded-md file:border-0 file:bg-surface-secondary file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-body hover:file:bg-hover"
            :disabled="saving"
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
          <span v-if="saving" class="me-2 inline-block h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
          {{ saving ? $t('signatory_manager.saving') : $t('signatory_manager.save') }}
        </button>
        <button
          type="button"
          :disabled="saving"
          class="inline-flex h-9 rounded-lg border border-line-default bg-surface px-4 text-sm font-medium text-body transition-colors hover:bg-hover sm:w-auto"
          @click="setEnabled(active.id, false)"
        >
          {{ $t('signatory_manager.disable') }}
        </button>
        <button
          type="button"
          :disabled="saving"
          class="inline-flex h-9 rounded-lg border border-line-default bg-surface px-4 text-sm font-medium text-danger transition-colors hover:bg-hover sm:w-auto"
          @click="deleteSignatory(active.id)"
        >
          {{ $t('signatory_manager.delete') }}
        </button>
      </div>
    </div>

    <div v-else class="mt-5 rounded-lg border border-line-default bg-surface-secondary p-5 text-center">
      <p class="text-sm font-medium text-alert-warning-text">{{ $t('signatory_manager.no_active') }}</p>
      <p class="mt-1 text-xs text-muted">{{ $t('signatory_manager.no_active_hint') }}</p>
    </div>

    <form
      v-if="creating"
      class="mt-5 space-y-4 rounded-lg border border-line-light bg-surface-secondary p-4"
      @submit.prevent="create"
    >
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
          <label for="new-signatory-name" class="mb-1.5 block text-xs font-medium text-body">{{ $t('signatory_manager.new_name') }}</label>
          <input
            id="new-signatory-name"
            v-model="draft.name"
            type="text"
            maxlength="80"
            required
            :placeholder="$t('signatory_manager.new_name_placeholder')"
            class="w-full rounded-lg px-3 py-2 text-sm text-heading placeholder:text-subtle focus:outline-none"
          >
        </div>
        <div>
          <label for="new-signatory-designation" class="mb-1.5 block text-xs font-medium text-body">{{ $t('signatory_manager.new_designation') }}</label>
          <input
            id="new-signatory-designation"
            v-model="draft.designation"
            type="text"
            maxlength="120"
            :placeholder="$t('signatory_manager.new_designation_placeholder')"
            class="w-full rounded-lg px-3 py-2 text-sm text-heading placeholder:text-subtle focus:outline-none"
          >
        </div>
      </div>

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
          <label for="new-signatory-signature" class="mb-1.5 block text-xs font-medium text-body">{{ $t('signatory_manager.signature_image') }}</label>
          <input
            id="new-signatory-signature"
            ref="createSignatureInput"
            type="file"
            accept=".png,.jpg,.jpeg,.webp,.svg"
            class="w-full rounded-lg px-3 py-1.5 text-sm text-body file:me-3 file:rounded-md file:border-0 file:bg-surface file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-body hover:file:bg-hover"
            :disabled="saving"
            @change="onCreateSignatureChange"
          >
        </div>
        <div>
          <label for="new-signatory-seal" class="mb-1.5 block text-xs font-medium text-body">{{ $t('signatory_manager.seal_image') }}</label>
          <input
            id="new-signatory-seal"
            ref="createSealInput"
            type="file"
            accept=".png,.jpg,.jpeg,.webp,.svg"
            class="w-full rounded-lg px-3 py-1.5 text-sm text-body file:me-3 file:rounded-md file:border-0 file:bg-surface file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-body hover:file:bg-hover"
            :disabled="saving"
            @change="onCreateSealChange"
          >
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
          <label class="inline-flex items-center gap-2 rounded-md border border-line-default bg-surface p-2 cursor-pointer">
            <input v-model="draft.showSignature" type="checkbox" class="h-4 w-4" :disabled="saving">
            <span class="text-sm text-body">{{ $t('signatory_manager.show_signature') }}</span>
          </label>
          <label class="inline-flex items-center gap-2 rounded-md border border-line-default bg-surface p-2 cursor-pointer">
            <input v-model="draft.showSeal" type="checkbox" class="h-4 w-4" :disabled="saving">
            <span class="text-sm text-body">{{ $t('signatory_manager.show_seal') }}</span>
          </label>
        </div>
        <button
          type="submit"
          :disabled="saving"
          class="inline-flex h-9 w-full items-center justify-center rounded-lg bg-primary-600 px-4 text-sm font-medium text-white transition-colors hover:bg-primary-700 disabled:opacity-50 sm:w-auto"
        >
          {{ saving ? $t('signatory_manager.creating') : $t('signatory_manager.add') }}
        </button>
      </div>
    </form>

    <div class="mt-5">
      <div class="flex items-center justify-between gap-2">
        <h4 class="text-sm font-semibold text-heading">{{ $t('signatory_manager.all_signatories') }}</h4>
        <button
          type="button"
          class="inline-flex h-8 items-center justify-center rounded-lg border border-line-default bg-surface px-3 text-xs font-medium text-body transition-colors hover:bg-hover"
          @click="toggleCreate"
        >
          {{ creating ? $t('general.cancel') : $t('signatory_manager.add') }}
        </button>
      </div>
      <ul v-if="signatories.length" class="mt-3 divide-y divide-line-default rounded-lg border border-line-default bg-surface">
        <li v-for="item in signatories" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5">
          <div class="text-sm">
            <span class="font-medium text-heading">{{ item.name }}</span>
            <span v-if="item.designation" class="text-muted"> / {{ item.designation }}</span>
            <span v-if="item.enabled" class="ms-2 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium text-white" style="background-color: var(--color-status-green);color: var(--color-text-on-green);">{{ $t('signatory_manager.enabled') }}</span>
          </div>
          <div class="flex items-center gap-2">
            <button
              v-if="! item.enabled"
              type="button"
              class="inline-flex h-8 items-center justify-center rounded-lg border border-line-default bg-surface px-3 text-xs font-medium text-body transition-colors hover:bg-hover"
              @click="setEnabled(item.id, true)"
            >
              {{ $t('signatory_manager.make_active') }}
            </button>
            <button
              type="button"
              class="inline-flex h-8 items-center justify-center rounded-lg border border-line-default bg-surface px-3 text-xs font-medium text-danger transition-colors hover:bg-hover"
              @click="deleteSignatory(item.id)"
            >
              {{ $t('signatory_manager.delete') }}
            </button>
          </div>
        </li>
      </ul>
      <p v-else class="mt-3 text-xs text-muted">{{ $t('signatory_manager.no_signatories') }}</p>
    </div>
  </section>
</template>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { client as apiClient } from '@/scripts/api/client'

const { t } = useI18n()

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
const errorMsg = ref('')
const successMsg = ref('')

const displayName = ref('')
const displayDesignation = ref('')
const showSignature = ref(true)
const showSeal = ref(false)

const editSignatureFile = ref<File | null>(null)
const editSealFile = ref<File | null>(null)
const editSignaturePreview = ref('')
const editSealPreview = ref('')

const draft = ref({
  name: '',
  designation: '',
  signatureFile: null as File | null,
  showSignature: true,
  showSeal: true,
})
const createSealFile = ref<File | null>(null)

const signatureInput = ref<HTMLInputElement | null>(null)
const sealInput = ref<HTMLInputElement | null>(null)
const createSignatureInput = ref<HTMLInputElement | null>(null)
const createSealInput = ref<HTMLInputElement | null>(null)

function endpoint(id: string): string {
  return '/api/v1/admin/signatories/' + encodeURIComponent(id)
}

function imageSrc(relative: string | undefined | null): string {
  if (! relative) return ''
  if (relative.startsWith('data:') || relative.startsWith('blob:')) return relative
  return '/storage/' + relative.replace(/^\/+/, '')
}

function revokePreview(url: string): void {
  if (url && url.startsWith('blob:')) {
    URL.revokeObjectURL(url)
  }
}

function clearEditFiles(): void {
  revokePreview(editSignaturePreview.value)
  revokePreview(editSealPreview.value)
  editSignaturePreview.value = ''
  editSealPreview.value = ''
  editSignatureFile.value = null
  editSealFile.value = null
  if (signatureInput.value) signatureInput.value.value = ''
  if (sealInput.value) sealInput.value.value = ''
}

function fields(values: Record<string, string>): FormData {
  const form = new FormData()
  Object.entries(values).forEach(([key, value]) => form.append(key, value))
  return form
}

async function patchSignatory(id: string, form: FormData): Promise<void> {
  // PHP/php-fpm only parses multipart/form-data ($_POST and $_FILES) on POST.
  form.append('_method', 'PATCH')
  await apiClient.post(endpoint(id), form, {
    headers: { 'Content-Type': 'multipart/form-data' },
  })
}

async function request(action: () => Promise<unknown>, okMessage?: string): Promise<void> {
  saving.value = true
  errorMsg.value = ''
  successMsg.value = ''
  try {
    await action()
    await refresh()
    if (okMessage) {
      successMsg.value = okMessage
    }
  } catch (err: unknown) {
    const anyErr = err as { response?: { data?: { message?: string } }; message?: string }
    errorMsg.value = anyErr?.response?.data?.message || anyErr?.message || t('signatory_manager.could_not_save')
  } finally {
    saving.value = false
  }
}

async function loadActive(): Promise<void> {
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

async function loadAll(): Promise<void> {
  try {
    const { data } = await apiClient.get('/api/v1/admin/signatories')
    signatories.value = data.signatories ?? []
  } catch {
    signatories.value = []
  }
}

async function refresh(): Promise<void> {
  await Promise.all([loadActive(), loadAll()])
}

function onSignatureChange(e: Event): void {
  const file = (e.target as HTMLInputElement).files?.[0] ?? null
  revokePreview(editSignaturePreview.value)
  editSignatureFile.value = file
  editSignaturePreview.value = file ? URL.createObjectURL(file) : ''
}

function onSealChange(e: Event): void {
  const file = (e.target as HTMLInputElement).files?.[0] ?? null
  revokePreview(editSealPreview.value)
  editSealFile.value = file
  editSealPreview.value = file ? URL.createObjectURL(file) : ''
}

function onCreateSignatureChange(e: Event): void {
  draft.value.signatureFile = (e.target as HTMLInputElement).files?.[0] ?? null
}

function onCreateSealChange(e: Event): void {
  createSealFile.value = (e.target as HTMLInputElement).files?.[0] ?? null
}

async function removeSignature(): Promise<void> {
  revokePreview(editSignaturePreview.value)
  editSignaturePreview.value = ''
  editSignatureFile.value = null
  if (signatureInput.value) signatureInput.value.value = ''
  const current = active.value
  if (! current?.signature) return
  await request(() => patchSignatory(current.id, fields({ remove_signature: '1' })), t('signatory_manager.signature_removed'))
}

async function removeSeal(): Promise<void> {
  revokePreview(editSealPreview.value)
  editSealPreview.value = ''
  editSealFile.value = null
  if (sealInput.value) sealInput.value.value = ''
  const current = active.value
  if (! current?.seal) return
  await request(() => patchSignatory(current.id, fields({ remove_seal: '1' })), t('signatory_manager.seal_removed'))
}

async function setEnabled(id: string, enabled: boolean): Promise<void> {
  await request(() => patchSignatory(id, fields({ enabled: enabled ? '1' : '0' })))
}

async function deleteSignatory(id: string): Promise<void> {
  if (! window.confirm(t('signatory_manager.confirm_delete'))) return
  await request(() => apiClient.delete(endpoint(id)), t('signatory_manager.signatory_deleted'))
}

async function save(): Promise<void> {
  const current = active.value
  if (! current) return
  const form = new FormData()
  form.append('name', displayName.value)
  form.append('designation', displayDesignation.value ?? '')
  form.append('show_signature', showSignature.value ? '1' : '0')
  form.append('show_seal', showSeal.value ? '1' : '0')
  form.append('enabled', current.enabled ? '1' : '0')
  if (editSignatureFile.value) {
    form.append('signature', editSignatureFile.value)
  }
  if (editSealFile.value) {
    form.append('seal', editSealFile.value)
  }
  await request(async () => {
    await patchSignatory(current.id, form)
    clearEditFiles()
  }, t('signatory_manager.signatory_saved'))
}

function resetDraft(): void {
  draft.value = { name: '', designation: '', signatureFile: null, showSignature: true, showSeal: true }
  createSealFile.value = null
  if (createSignatureInput.value) createSignatureInput.value.value = ''
  if (createSealInput.value) createSealInput.value.value = ''
}

function toggleCreate(): void {
  creating.value = ! creating.value
  if (creating.value) resetDraft()
}

async function create(): Promise<void> {
  const name = draft.value.name.trim()
  if (! name) return
  const form = new FormData()
  form.append('name', name)
  form.append('designation', draft.value.designation.trim())
  form.append('show_signature', draft.value.showSignature ? '1' : '0')
  form.append('show_seal', draft.value.showSeal ? '1' : '0')
  if (draft.value.signatureFile) form.append('signature', draft.value.signatureFile)
  if (createSealFile.value) form.append('seal', createSealFile.value)
  await request(async () => {
    await apiClient.post('/api/v1/admin/signatories', form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    creating.value = false
    resetDraft()
  }, t('signatory_manager.signatory_created'))
}

onBeforeUnmount(() => {
  revokePreview(editSignaturePreview.value)
  revokePreview(editSealPreview.value)
})

onMounted(refresh)
</script>
