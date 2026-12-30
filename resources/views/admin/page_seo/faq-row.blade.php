<div class="faq-row border rounded p-3 mb-3">
    <div class="form-group">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <label for="faq_q_{{ $i }}" class="mb-0">Question</label>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary" data-faq="up" aria-label="Move up"><i class="fas fa-arrow-up"></i></button>
                <button type="button" class="btn btn-outline-secondary" data-faq="down" aria-label="Move down"><i class="fas fa-arrow-down"></i></button>
                <button type="button" class="btn btn-outline-danger" data-faq="remove" aria-label="Remove"><i class="fas fa-trash"></i></button>
            </div>
        </div>
        <input type="text" id="faq_q_{{ $i }}" name="faqs[{{ $i }}][question]" maxlength="255" class="form-control" value="{{ $faq['question'] ?? '' }}">
    </div>
    <div class="form-group mb-0">
        <label for="faq_a_{{ $i }}">Answer</label>
        <textarea id="faq_a_{{ $i }}" name="faqs[{{ $i }}][answer]" rows="3" maxlength="2000" class="form-control">{{ $faq['answer'] ?? '' }}</textarea>
    </div>
</div>
