<?php

namespace App\Services\Reference;

use App\Enums\CaseCategory;
use App\Models\Reference\DisputeType;

/**
 * The starting list of dispute types for civil and commercial cases. Types missing from the database are created;
 * names and kinds changed in the staff panel are kept.
 *
 * The commercial types follow the matters the Commercial Court hears and are provisional until the programme
 * confirms the list (docs/DECISIONS.md).
 */
final class DisputeTypes
{
    /**
     * code => [name (sq), name (en), name (sr), kinds of case]
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: list<CaseCategory>}>
     */
    public const TYPES = [
        'property' => ['Pronësore', 'Property', 'Imovinski', [CaseCategory::Civil]],
        'labour' => ['Marrëdhënie pune', 'Labour', 'Radni odnos', [CaseCategory::Civil]],
        'family' => ['Familjare', 'Family', 'Porodični', [CaseCategory::Civil]],
        'inheritance' => ['Trashëgimi', 'Inheritance', 'Nasledstvo', [CaseCategory::Civil]],
        'contract' => ['Kontraktuale', 'Contract', 'Ugovorni', [CaseCategory::Civil, CaseCategory::Commercial]],
        'damages' => ['Kompensim dëmi', 'Damages', 'Naknada štete', [CaseCategory::Civil, CaseCategory::Commercial]],
        'company' => ['Statusore e shoqërive tregtare', 'Company law', 'Statusni spor privrednih društava', [CaseCategory::Commercial]],
        'insolvency' => ['Falimentim', 'Insolvency', 'Stečaj', [CaseCategory::Commercial]],
        'intellectual_property' => ['Pronësi intelektuale', 'Intellectual property', 'Intelektualna svojina', [CaseCategory::Commercial]],
        'competition' => ['Konkurrencë', 'Competition', 'Konkurencija', [CaseCategory::Commercial]],
        'other' => ['Tjetër', 'Other', 'Drugo', [CaseCategory::Civil, CaseCategory::Commercial]],
    ];

    public function sync(): void
    {
        foreach (self::TYPES as $code => [$sq, $en, $sr, $categories]) {
            DisputeType::withTrashed()->firstOrCreate(['code' => $code], [
                'name_sq' => $sq,
                'name_en' => $en,
                'name_sr' => $sr,
                'case_categories' => array_map(fn (CaseCategory $category): string => $category->value, $categories),
                'is_active' => true,
            ]);
        }
    }
}
