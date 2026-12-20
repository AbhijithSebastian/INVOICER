<template>
  <section class="rounded-xl border border-line-default bg-surface p-5 sm:p-6">
    <header>
      <h3 class="text-base font-semibold tracking-tight text-heading">
        Import HTML Design Template
      </h3>
      <p class="mt-1 max-w-2xl text-sm text-muted">
        Upload a custom <code class="rounded bg-surface-secondary px-1 py-0.5 text-xs">.html</code>
        Blade template to store in your template library.
      </p>
    </header>

    <form
      class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3 sm:items-end"
      @submit.prevent="uploadTemplate"
    >
      <div>
        <label class="mb-1.5 block text-xs font-medium text-body">Template Name</label>
        <input
          v-model="templateName"
          type="text"
          maxlength="50"
          required
          placeholder="e.g. Custom A4"
          class="w-full rounded-lg px-3 py-2 text-sm text-heading placeholder:text-subtle focus:outline-none"
        >
      </div>

      <div>
        <label class="mb-1.5 block text-xs font-medium text-body">
          HTML File (.html, .htm, .txt)
        </label>
        <input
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
          {{ uploading ? 'Uploading...' : 'Upload Template' }}
        </button>
      </div>
    </form>

    <p v-if="errorMsg" class="mt-2 text-xs text-danger">
      {{ errorMsg }}
    </p>

    <div class="mt-7 border-t border-line-light pt-5">
      <div class="flex items-center justify-between gap-3">
        <h4 class="text-sm font-semibold text-heading">Available Templates</h4>
        <span class="text-xs text-muted">{{ templates.length }} total</span>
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
            :aria-label="`Preview ${tpl.label}`"
            @click="openPreview(tpl)"
          >
            <img
              v-if="templatePreviews[tpl.name]"
              :src="templatePreviews[tpl.name]"
              :alt="`${tpl.label} preview`"
              class="aspect-[210/297] w-full object-cover object-top transition-transform duration-200 group-hover:scale-[1.02]"
            >
            <div
              v-else
              class="flex aspect-[210/297] w-full items-center justify-center text-xs text-muted"
            >
              No preview
            </div>
            <span
              class="pointer-events-none absolute inset-x-0 bottom-0 bg-heading/60 px-3 py-1.5 text-center text-xs font-medium text-white opacity-0 transition-opacity group-hover:opacity-100"
            >
              View template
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
                  v-if="tpl.is_built_in"
                  class="rounded-full bg-surface-tertiary px-2 py-0.5 text-[10px] font-medium text-muted"
                >
                  Built-in
                </span>
                <span
                  v-if="activeTemplate === tpl.name"
                  class="rounded-full bg-primary-50 px-2 py-0.5 text-[10px] font-medium text-primary-700"
                >
                  Default
                </span>
              </div>
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
              <button
                v-if="activeTemplate !== tpl.name"
                type="button"
                class="rounded-md px-2.5 py-1.5 text-xs font-medium text-body transition-colors hover:bg-hover"
                @click="setDefault(tpl.name)"
              >
                Set as Default
              </button>
              <button
                v-if="!tpl.is_built_in"
                type="button"
                class="rounded-md px-2.5 py-1.5 text-xs font-medium text-danger transition-colors hover:bg-hover"
                @click="deleteTemplate(tpl.name)"
              >
                Delete
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <details class="mt-5 rounded-lg border border-line-light bg-surface-secondary px-4 py-3">
      <summary class="cursor-pointer text-xs font-semibold text-heading">
        Blade Placeholder Guide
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
        :aria-label="`${previewTemplate.label} preview`"
        class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl border border-line-default bg-surface shadow-xl"
      >
        <div class="flex items-center justify-between gap-4 border-b border-line-light px-5 py-3">
          <div class="min-w-0">
            <h4 class="truncate text-sm font-semibold text-heading">{{ previewTemplate.label }}</h4>
            <p class="truncate font-mono text-xs text-muted">{{ previewTemplate.name }}</p>
          </div>
          <button
            type="button"
            class="rounded-md px-3 py-1.5 text-xs font-medium text-body transition-colors hover:bg-hover"
            @click="previewTemplate = null"
          >
            Close
          </button>
        </div>
        <div class="overflow-auto bg-surface-secondary p-4">
          <img
            v-if="templatePreviews[previewTemplate.name]"
            :src="templatePreviews[previewTemplate.name]"
            :alt="`${previewTemplate.label} preview`"
            class="mx-auto w-full max-w-2xl rounded border border-line-default bg-surface"
          >
          <p v-else class="py-12 text-center text-sm text-muted">No preview available.</p>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { client as apiClient } from '@/scripts/api/client'

interface TemplateItem {
  name: string
  label: string
  is_built_in: boolean
}

const templates = ref<TemplateItem[]>([])
const templatePreviews = ref<Record<string, string>>({})
const previewTemplate = ref<TemplateItem | null>(null)
const activeTemplate = ref<string>('invoice1')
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
  await loadPreviews()
}

function onFileChange(e: Event) {
  const target = e.target as HTMLInputElement
  selectedFile.value = target.files?.[0] ?? null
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
    errorMsg.value = err instanceof Error ? err.message : 'Upload failed.'
  } finally {
    uploading.value = false
  }
}

async function setDefault(name: string) {
  activeTemplate.value = name
  await apiClient.put('/api/v1/company/settings', {
    settings: { invoice_template: name },
  })
}

async function deleteTemplate(name: string) {
  await apiClient.delete(`/api/v1/admin/invoice-templates/${encodeURIComponent(name)}`)
  await loadTemplates()
}

onMounted(loadTemplates)
</script>
