<?php

namespace Tihloh\Prefab\Logs\Support;

/**
 * Immutable display context. Call at mutation time, in the caller's transaction.
 * Only explicitly approved fields and trusted display labels belong here.
 */
final class AuditSnapshot
{
    public static function capture(
        ?string $actorLabel, ?string $subjectLabel,
        array $before = [], array $after = [], array $allowedFields = [],
        array $references = [], array $exclude = []
    ): array {
        $safe = static function (array $row) use ($allowedFields, $exclude): array {
            $result = [];
            foreach ($allowedFields as $field) {
                if (!is_string($field) || in_array($field, $exclude, true) ||
                    self::sensitive($field) || !array_key_exists($field, $row)) { continue; }
                $value = $row[$field];
                if (is_scalar($value) || $value === null) { $result[$field] = $value; }
            }
            return $result;
        };
        $labels = [];
        foreach ($references as $field => $pair) {
            if (!is_string($field) || self::sensitive($field) || in_array($field, $exclude, true) ||
                !in_array($field, $allowedFields, true) || !is_array($pair)) { continue; }
            $labels[$field] = [
                'before' => self::label($pair['before'] ?? null),
                'now' => self::label($pair['now'] ?? null),
            ];
        }
        return [
            'actor_label' => self::label($actorLabel),
            'subject_label' => self::label($subjectLabel),
            'before' => $safe($before), 'after' => $safe($after),
            'references' => $labels,
        ];
    }

    private static function sensitive(string $field): bool
    {
        return (bool) preg_match('/password|credential|secret|token|cookie|authorization|api.?key|access.?key|guest.?key|claim.?code|voucher.?code|email|phone/i', $field);
    }

    private static function label(mixed $value): ?string
    {
        if (!is_string($value) || trim($value) === '') { return null; }
        // Do not silently accept unbounded text or arbitrary nested payloads.
        return strlen($value) <= 1024 ? trim($value) : null;
    }
}
