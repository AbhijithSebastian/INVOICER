<template>
  <div class="space-y-6">
    <h1 v-if="isStandaloneTemplatesPage" class="sr-only">{{ $t('template_library.templates') }}</h1>
    <section class="rounded-xl border border-line-default bg-surface p-5 sm:p-6">
    <header>
      <h3 class="text-base font-semibold tracking-tight text-heading">
        {{ $t('template_library.import_title') }}
      </h3>
      <i18n-t keypath="template_library.import_description" tag="p" class="mt-1 max-w-2xl text-sm text-muted">
        <template #code>
          <code class="rounded bg-surface-secondary px-1 py-0.5 text-xs">.html</code>
        </template>
      </i18n-t>
    </header>

    <form
      class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3 sm:items-end"
      @submit.prevent="uploadTemplate"
    >
      <div>
        <label for="template-name" class="mb-1.5 block text-xs font-medium text-body">{{ $t('template_library.template_name') }}</label>
        <input
          id="template-name"
          v-model="templateName"
          type="text"
          maxlength="50"
          required
          :placeholder="$t('template_library.template_name_placeholder')"
          class="w-full rounded-lg px-3 py-2 text-sm text-heading placeholder:text-subtle focus:outline-none"
        >
      </div>

      <div>
        <label for="template-html-file" class="mb-1.5 block text-xs font-medium text-body">
          {{ $t('template_library.html_file') }}
        </label>
        <input
          id="template-html-file"
          ref="fileInput"
          type="file"
          accept=".html,.htm,.txt"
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
          {{ uploading ? $t('template_library.uploading') : $t('template_library.upload') }}
        </button>
      </div>
    </form>

    <p v-if="errorMsg" class="mt-2 text-xs text-danger">
      {{ errorMsg }}
    </p>

    <div v-if="legacyTemplates.length" class="mt-5 rounded-lg border border-line-default bg-alert-warning-bg px-4 py-3 text-xs text-alert-warning-text">
      <p class="font-semibold">{{ $t('template_library.legacy_detected') }}</p>
      <p class="mt-1">
        {{ $t('template_library.legacy_warning', { templates: legacyTemplates.join(', ') }) }}
      </p>
    </div>

    <div class="mt-7 border-t border-line-light pt-5">
      <div class="flex items-center justify-between gap-3">
        <h4 class="text-sm font-semibold text-heading">{{ $t('template_library.available') }}</h4>
        <span class="text-xs text-muted">{{ $t('template_library.total', { count: templates.length }) }}</span>
      </div>

      <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div
          v-for="tpl in templates"
          :key="tpl.name"
          class="flex flex-col overflow-hidden rounded-lg border border-line-default bg-surface-secondary"
        >
          <button
            type="button"
            class="group relative block w-full overflow-hidden border-b border-line-light bg-surface text-start"
            :aria-label="$t('template_library.preview_named', { name: tpl.label })"
            @click="openPreview(tpl)"
          >
            <img
              v-if="templatePreviews[tpl.name]"
              :src="templatePreviews[tpl.name]"
              :alt="$t('template_library.preview_image', { label: tpl.label })"
              class="aspect-[210/297] w-full object-cover object-top transition-transform duration-200 group-hover:scale-[1.02]"
            >
            <div
              v-else
              class="flex aspect-[210/297] w-full items-center justify-center text-xs text-muted"
            >
              {{ $t('template_library.no_preview') }}
            </div>
            <span
              class="pointer-events-none absolute inset-x-0 bottom-0 bg-heading/60 px-3 py-1.5 text-center text-xs font-medium text-white opacity-0 transition-opacity group-hover:opacity-100"
            >
              {{ $t('template_library.view_template') }}
            </span>
          </button>

          <div class="flex flex-1 items-center justify-between gap-3 px-4 py-3">
            <div class="min-w-0">
              <div class="truncate text-sm font-medium text-heading">
                {{ tpl.label }}
              </div>
              <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-muted">
                <span class="truncate font-mono">{{ tpl.name }}</span>
                <span
                  v-if="activeTemplate === tpl.name"
                  class="rounded-full bg-primary-50 px-2 py-0.5 text-[10px] font-medium text-primary-700"
                >
                  {{ $t('template_library.default_template') }}
                </span>
                <span
                  v-if="tpl.is_built_in"
                  class="rounded-full bg-surface-tertiary px-2 py-0.5 text-[10px] font-medium text-muted"
                >
                  {{ $t('template_library.built_in') }}
                </span>
              </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center justify-end gap-1.5">
              <button
                type="button"
                class="rounded-md border border-line-default px-2.5 py-1.5 text-xs font-medium text-body transition-colors hover:bg-hover"
                :aria-label="tpl.is_default ? $t('template_library.inspect_default_named', { label: tpl.label }) : $t('template_library.preview_named', { name: tpl.label })"
                @click="openPreview(tpl)"
              >
                {{ tpl.is_default ? $t('template_library.inspect') : $t('template_library.preview') }}
              </button>
              <button
                v-if="activeTemplate !== tpl.name"
                type="button"
                class="rounded-md px-2.5 py-1.5 text-xs font-medium text-body transition-colors hover:bg-hover"
                @click="setDefault(tpl.name)"
              >
                {{ $t('template_library.set_as_default') }}
              </button>
              <button
                v-if="! tpl.is_built_in && ! tpl.is_default"
                type="button"
                class="rounded-md px-2.5 py-1.5 text-xs font-medium text-danger transition-colors hover:bg-hover"
                @click="deleteTemplate(tpl.name)"
              >
                {{ $t('template_library.delete') }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <details class="mt-5 rounded-lg border border-line-light bg-surface-secondary px-4 py-3">
      <summary class="cursor-pointer text-xs font-semibold text-heading">
        {{ $t('template_library.placeholder_guide') }}
      </summary>
      <ul class="mt-2 list-disc space-y-1 pl-5 font-mono text-xs text-muted">
        <li>&#123;&#123; $invoice-&gt;invoice_number &#125;&#125;</li>
        <li>&#123;&#123; $invoice-&gt;user-&gt;name &#125;&#125;</li>
        <li>@foreach($invoice-&gt;items as $item) ... @endforeach</li>
        <li>@foreach($invoice-&gt;fields as $field) ... @endforeach</li>
      </ul>
    </details>

    <div
      v-if="previewTemplate"
      class="fixed inset-0 z-50 flex items-center justify-center bg-heading/60 p-4"
      role="presentation"
      @click.self="previewTemplate = null"
    >
      <div
        role="dialog"
        aria-modal="true"
        :aria-label="$t('template_library.preview_image', { label: previewTemplate.label })"
        class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl border border-line-default bg-surface shadow-xl"
      >
        <div class="flex items-center justify-between gap-4 border-b border-line-light px-5 py-3">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-1.5">
              <h4 class="truncate text-sm font-semibold text-heading">{{ previewTemplate.label }}</h4>
              <span v-if="previewTemplate.is_default" class="rounded-full bg-primary-50 px-2 py-0.5 text-[10px] font-medium text-primary-700">{{ $t('template_library.default_template') }}</span>
              <span v-if="previewTemplate.is_built_in" class="rounded-full bg-surface-tertiary px-2 py-0.5 text-[10px] font-medium text-muted">{{ $t('template_library.built_in') }}</span>
              <span class="rounded-full bg-surface-tertiary px-2 py-0.5 text-[10px] font-medium text-muted">{{ $t('template_library.read_only_preview') }}</span>
            </div>
            <p class="truncate font-mono text-xs text-muted">{{ previewTemplate.name }}</p>
          </div>
          <button
            type="button"
            class="rounded-md px-3 py-1.5 text-xs font-medium text-body transition-colors hover:bg-hover"
            @click="previewTemplate = null"
          >
            {{ $t('template_library.close') }}
          </button>
        </div>
        <div class="overflow-auto bg-surface-secondary p-4">
          <img
            v-if="templatePreviews[previewTemplate.name]"
            :src="templatePreviews[previewTemplate.name]"
            :alt="$t('template_library.preview_image', { label: previewTemplate.label })"
            class="mx-auto w-full max-w-2xl rounded border border-line-default bg-surface"
          >
          <p v-else class="py-12 text-center text-sm text-muted">{{ $t('template_library.no_preview_available') }}</p>
        </div>
      </div>
    </div>
    </section>

    <SignatoryManager />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { client as apiClient } from '@/scripts/api/client'
import { useUserStore } from '@/scripts/stores/user.store'
import SignatoryManager from '@/scripts/features/company/settings/components/SignatoryManager.vue'

interface TemplateItem {
  name: string
  label: string
  is_built_in: boolean
  is_default?: boolean
}

const { t } = useI18n()
const route = useRoute()
const isStandaloneTemplatesPage = computed(() => route.name === 'templates.index')
const userStore = useUserStore()
const templates = ref<TemplateItem[]>([])
const legacyTemplates = ref<string[]>([])
const templatePreviews = ref<Record<string, string>>({})
const previewTemplate = ref<TemplateItem | null>(null)
const activeTemplate = ref<string>('original_template')
const templateName = ref('')
const selectedFile = ref<File | null>(null)
const fileInput = ref<HTMLInputElement | null>(null)
const uploading = ref(false)
const errorMsg = ref('')

function openPreview(tpl: TemplateItem) {
  previewTemplate.value = tpl
}

async function loadPreviews() {
  try {
    const { data } = await apiClient.get('/api/v1/invoices/templates')
    const map: Record<string, string> = {}
    for (const item of data.invoiceTemplates ?? []) {
      if (item?.name && item?.path) {
        map[item.name] = item.path
      }
    }
    templatePreviews.value = map
  } catch {
    templatePreviews.value = {}
  }
}

async function loadTemplates() {
  const { data } = await apiClient.get('/api/v1/admin/invoice-templates')
  templates.value = data.templates ?? []
  legacyTemplates.value = data.legacy_templates ?? []
  const builtInDefault = templates.value.find((tpl) => tpl.is_default)?.name ?? 'original_template'
  activeTemplate.value = userStore.currentUserSettings.default_invoice_template || builtInDefault
  await loadPreviews()
}

function onFileChange(e: Event) {
  const target = e.target as HTMLInputElement
  const file = target.files?.[0] ?? null
  if (file && file.size > 2 * 1024 * 1024) {
    errorMsg.value = t('template_library.file_too_large')
    selectedFile.value = null
    target.value = ''
    return
  }
  errorMsg.value = ''
  selectedFile.value = file
}

async function uploadTemplate() {
  if (!selectedFile.value || !templateName.value.trim()) return
  uploading.value = true
  errorMsg.value = ''
  try {
    const formData = new FormData()
    formData.append('template_name', templateName.value.trim())
    formData.append('html_file', selectedFile.value)
    await apiClient.post('/api/v1/admin/invoice-templates', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    templateName.value = ''
    selectedFile.value = null
    if (fileInput.value) fileInput.value.value = ''
    await loadTemplates()
  } catch (err: unknown) {
    const anyErr = err as { response?: { data?: { message?: string } }; message?: string }
    errorMsg.value = anyErr?.response?.data?.message || anyErr?.message || t('template_library.upload_failed')
  } finally {
    uploading.value = false
  }
}

async function setDefault(name: string) {
  errorMsg.value = ''
  try {
    await userStore.updateUserSettings({
      settings: { default_invoice_template: name },
    })
    activeTemplate.value = name
  } catch (err: unknown) {
    const anyErr = err as { response?: { data?: { message?: string } }; message?: string }
    errorMsg.value = anyErr?.response?.data?.message || anyErr?.message || t('template_library.set_default_failed')
  }
}

async function deleteTemplate(name: string) {
  await apiClient.delete(`/api/v1/admin/invoice-templates/${encodeURIComponent(name)}`)
  await loadTemplates()
}

onMounted(loadTemplates)
</script>
