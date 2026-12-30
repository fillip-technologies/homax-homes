{{-- FAQ rows with add / remove / reorder. Needs $saved (array of question + answer, or null).
     Validate with App\Support\Faqs. --}}
@php
    $faqs = old('faqs', $errors->any() ? [] : ($saved ?? []));
@endphp
<div class="card">
    <div class="card-header"><h3 class="card-title">FAQs</h3></div>
    <div class="card-body">
        <p class="text-muted">Shown at the bottom of the page, in this order. With no FAQs the section is hidden.</p>
        <div id="faqList">
            @foreach ($faqs as $i => $faq)
                @include('admin.partials.faq-row', ['i' => $i, 'faq' => $faq])
            @endforeach
        </div>
        <button type="button" id="faqAdd" class="btn btn-outline-primary"><i class="fas fa-plus mr-1"></i> Add FAQ</button>
        <template id="faqTemplate">
            @include('admin.partials.faq-row', ['i' => '__i__', 'faq' => []])
        </template>
    </div>
</div>
<script>
    (function () {
        const list = document.getElementById('faqList');
        let next = {{ count($faqs) ? max(array_map('intval', array_keys($faqs))) + 1 : 0 }};

        document.getElementById('faqAdd').addEventListener('click', () => {
            list.insertAdjacentHTML('beforeend', document.getElementById('faqTemplate').innerHTML.replaceAll('__i__', next++));
            list.lastElementChild.querySelector('input').focus();
        });

        list.addEventListener('click', (e) => {
            const button = e.target.closest('[data-faq]');
            if (!button) return;
            const row = button.closest('.faq-row');
            if (button.dataset.faq === 'remove') row.remove();
            if (button.dataset.faq === 'up' && row.previousElementSibling) row.previousElementSibling.before(row);
            if (button.dataset.faq === 'down' && row.nextElementSibling) row.nextElementSibling.after(row);
        });
    })();
</script>
