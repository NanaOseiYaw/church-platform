<?php

namespace App\Support;

/**
 * "What to expect" answers for first-time visitors, set in Dashboard →
 * Settings → Homepage and shown in the homepage's "New here?" section.
 *
 * Every field is optional. Nothing has a default text: a church that has not
 * answered a question shows nothing for it rather than a generic claim that
 * may not be true there (see PRODUCT.md, "only true things").
 */
class VisitInfo
{
    /** Field key => public label, in display order. */
    public const FIELDS = [
        'language'      => 'Language',
        'duration'      => 'How long',
        'children'      => 'Children',
        'getting_there' => 'Getting there',
        'arrival'       => 'When you arrive',
    ];

    /**
     * Every field, trimmed, empty ones as null — for the settings form.
     *
     * @return array<string, string|null>
     */
    public static function all(mixed $stored): array
    {
        $stored = is_array($stored) ? $stored : [];
        $out = [];
        foreach (array_keys(self::FIELDS) as $key) {
            $value = trim((string) ($stored[$key] ?? ''));
            $out[$key] = $value === '' ? null : $value;
        }

        return $out;
    }

    /**
     * Only the answered fields, labelled, for the public page.
     *
     * @return array<int, array{key: string, label: string, text: string}>
     */
    public static function forDisplay(mixed $stored): array
    {
        $items = [];
        foreach (self::all($stored) as $key => $text) {
            if ($text !== null) {
                $items[] = ['key' => $key, 'label' => self::FIELDS[$key], 'text' => $text];
            }
        }

        return $items;
    }
}
