<?php

namespace App\Support;

use Bavix\Wallet\Models\Transaction;
use Illuminate\Support\Carbon;

/**
 * Kinds of member savings and how they are recognised on wallet transactions.
 *
 * New deposits carry meta.kind (pokok | wajib | sukarela) and, for wajib, meta.period
 * ("2026-12"). Older deposits only have a free-text description, so their kind is read
 * from the words "pokok", "wajib" or "sukarela" in it. Deposits that are not savings at all
 * (loan disbursements, POS refunds) have no kind.
 */
class Simpanan
{
    public const KINDS = [
        'wajib' => 'Simpanan wajib',
        'sukarela' => 'Simpanan sukarela',
        'pokok' => 'Simpanan pokok',
    ];

    public static function label(?string $kind): string
    {
        return self::KINDS[$kind] ?? 'Simpanan';
    }

    /** Meta stored on the wallet deposit. */
    public static function meta(string $kind, ?Carbon $period, ?string $notes, array $extra = []): array
    {
        $description = self::label($kind)
            . ($kind === 'wajib' && $period ? ' ' . $period->isoFormat('MMMM YYYY') : '')
            . ($notes ? ': ' . $notes : '');

        return array_merge([
            'description' => $description,
            'kind' => $kind,
            'period' => $kind === 'wajib' && $period ? $period->format('Y-m') : null,
        ], $extra);
    }

    public static function kindOf(Transaction $tx): ?string
    {
        if (!empty($tx->meta['kind'])) {
            return $tx->meta['kind'];
        }
        $text = mb_strtolower((string) ($tx->meta['description'] ?? ''));
        foreach (array_keys(self::KINDS) as $kind) {
            if (str_contains($text, $kind)) {
                return $kind;
            }
        }

        return null;
    }

    /**
     * SQL condition on bavix "transactions" rows (alias t) that are deposits of the given kinds:
     * tagged with meta.kind, or untagged with the kind's word in the description.
     *
     * @return array{0: string, 1: array}
     */
    public static function kindSql(array $kinds, string $alias = 't'): array
    {
        $parts = [];
        $bindings = [];
        foreach ($kinds as $kind) {
            $parts[] = "({$alias}.meta->>'kind' = ? OR ({$alias}.meta->>'kind' IS NULL AND {$alias}.meta->>'description' ILIKE ?))";
            array_push($bindings, $kind, "%{$kind}%");
        }

        return ['(' . implode(' OR ', $parts) . ')', $bindings];
    }
}
