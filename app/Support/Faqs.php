<?php

namespace App\Support;

/** Validation and clean-up shared by every admin form with the FAQ editor (admin/partials/faq-editor). */
class Faqs
{
    public const RULES = [
        'faqs' => 'nullable|array|max:30',
        'faqs.*' => 'array',
        'faqs.*.question' => 'nullable|required_with:faqs.*.answer|string|max:255',
        'faqs.*.answer' => 'nullable|required_with:faqs.*.question|string|max:2000',
    ];

    public const MESSAGES = [
        'faqs.*.question.required_with' => 'Every FAQ answer needs a question.',
        'faqs.*.answer.required_with' => 'Every FAQ question needs an answer.',
    ];

    /** Validated rows in the order shown on screen, without the fully empty ones; null when none are left. */
    public static function clean(?array $rows): ?array
    {
        return collect($rows ?? [])
            ->filter(fn ($faq) => filled($faq['question'] ?? null))
            ->map(fn ($faq) => ['question' => $faq['question'], 'answer' => $faq['answer']])
            ->values()->all() ?: null;
    }
}
