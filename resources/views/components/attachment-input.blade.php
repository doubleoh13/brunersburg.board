@props(['label' => 'Attach images or PDFs'])

<label class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-stone-300 bg-white px-3 py-2 text-sm font-medium text-stone-600 shadow-sm transition hover:bg-stone-50">
    <span>📎</span>
    <span>{{ $label }}</span>
    <input type="file" name="attachments[]" multiple
           accept="{{ \App\Models\Attachment::acceptAttribute() }}"
           class="block w-0 text-xs file:hidden"
           onchange="this.nextElementSibling.textContent = this.files.length ? this.files.length + ' file(s) selected' : ''">
    <span class="text-xs font-normal text-stone-400"></span>
</label>
