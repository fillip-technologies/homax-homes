{{-- Meta title / description / keywords with character counters and a Google-style preview.
     Needs: $model (has meta_*), $defaultTitle, $defaultDescription, $previewUrl.
     Optional: $defaultKeywords. --}}
<div class="form-group">
    <label for="meta_title">Meta title</label>
    <input type="text" id="meta_title" name="meta_title" maxlength="100"
        class="form-control @error('meta_title') is-invalid @enderror"
        value="{{ old('meta_title', $model->meta_title) }}" placeholder="{{ $defaultTitle }}">
    <small class="text-muted"><span data-seo-count="meta_title" data-best="60">0</span> / 60 recommended. Leave blank to use the text shown in grey.</small>
</div>
<div class="form-group">
    <label for="meta_description">Meta description</label>
    <textarea id="meta_description" name="meta_description" rows="3" maxlength="300"
        class="form-control @error('meta_description') is-invalid @enderror"
        placeholder="{{ $defaultDescription }}">{{ old('meta_description', $model->meta_description) }}</textarea>
    <small class="text-muted"><span data-seo-count="meta_description" data-best="160">0</span> / 160 recommended.</small>
</div>
<div class="form-group">
    <label for="meta_keywords">Keywords</label>
    <input type="text" id="meta_keywords" name="meta_keywords" maxlength="500"
        class="form-control @error('meta_keywords') is-invalid @enderror"
        value="{{ old('meta_keywords', $model->meta_keywords) }}" placeholder="{{ $defaultKeywords ?? 'Comma separated' }}">
    <small class="text-muted">Comma separated. Google ignores this tag, so also use your keywords in the title, description and page text.</small>
</div>
<div class="form-group mb-0">
    <label>Google preview</label>
    <div class="border rounded p-3 bg-white" style="max-width:640px">
        <div class="small text-muted text-truncate">{{ $previewUrl }}</div>
        <div id="seoPreviewTitle" class="text-truncate" style="color:#1a0dab;font-size:1.2rem"></div>
        <div id="seoPreviewDescription" class="small" style="color:#4d5156;overflow-wrap:anywhere"></div>
    </div>
</div>
<script>
    (function () {
        const title = document.getElementById('meta_title');
        const description = document.getElementById('meta_description');
        const cut = (text, max) => text.length > max ? text.slice(0, max).trimEnd() + ' ...' : text;
        const refresh = () => {
            document.querySelectorAll('[data-seo-count]').forEach((el) => {
                const length = document.getElementById(el.dataset.seoCount).value.length;
                el.textContent = length;
                el.className = length > Number(el.dataset.best) ? 'text-danger font-weight-bold' : '';
            });
            document.getElementById('seoPreviewTitle').textContent = cut(title.value.trim() || title.placeholder, 60);
            document.getElementById('seoPreviewDescription').textContent = cut(description.value.trim() || description.placeholder, 160);
        };
        title.addEventListener('input', refresh);
        description.addEventListener('input', refresh);
        window.addEventListener('load', refresh);
        refresh();
    })();
</script>
