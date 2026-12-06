<?php

namespace App\Services;

use App\Models\BusinessFact;
use Illuminate\Support\Collection;

class BusinessFactReviewService
{
    private const SINGLE_VALUE_FIELDS = [
        'address',
        'business_description',
        'business_name',
        'city',
        'email',
        'location',
        'opening_hours',
        'phone',
        'street_address',
        'website',
        'website_url',
    ];

    public function conflicts(iterable $facts): Collection
    {
        return collect($facts)
            ->filter(fn (BusinessFact $fact): bool => in_array($fact->status, ['candidate', 'verified'], true))
            ->map(fn (BusinessFact $fact): array => [
                'key' => $this->conflictKey($fact),
                'fact' => $fact,
            ])
            ->filter(fn (array $item): bool => $item['key'] !== null)
            ->groupBy(fn (array $item): string => $item['key'])
            ->map(fn (Collection $group): Collection => $group->pluck('fact'))
            ->filter(fn (Collection $group): bool => $group
                ->map(fn (BusinessFact $fact): string => $this->normalize($fact->value))
                ->unique()
                ->count() > 1);
    }

    public function fieldHasConflict(iterable $facts, string $field): bool
    {
        return $this->conflicts($facts)->contains(
            fn (Collection $group): bool => $group->first()->field === $field,
        );
    }

    public function factIsConflicted(iterable $facts, int $factId): bool
    {
        return $this->conflicts($facts)->flatten(1)->contains(
            fn (BusinessFact $fact): bool => $fact->id === $factId,
        );
    }

    public function referencesAreVerified(iterable $facts, mixed $references): bool
    {
        if (! is_array($references) || $references === []) {
            return false;
        }

        $facts = collect($facts);
        $verifiedFields = $facts
            ->where('status', 'verified')
            ->pluck('field')
            ->unique()
            ->all();
        $conflictingFields = $this->conflicts($facts)
            ->map(fn (Collection $group): string => $group->first()->field)
            ->unique()
            ->all();

        return array_diff($references, $verifiedFields) === []
            && array_intersect($references, $conflictingFields) === [];
    }

    private function conflictKey(BusinessFact $fact): ?string
    {
        if (in_array($fact->field, self::SINGLE_VALUE_FIELDS, true)) {
            return $fact->field;
        }

        if ($fact->field === 'product_price'
            && preg_match('/^\s*(.+?)\s+[—–-]\s+(.+?)\s*$/u', $fact->value, $matches)) {
            return 'product_price:'.$this->normalize($matches[1]);
        }

        return null;
    }

    private function normalize(string $value): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($value)));
    }
}
