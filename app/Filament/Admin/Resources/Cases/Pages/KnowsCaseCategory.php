<?php

namespace App\Filament\Admin\Resources\Cases\Pages;

use App\Enums\CaseCategory;

/**
 * A page that knows which of the four kinds of case its form is for: the one chosen when registering
 * the case, or the category of the case being edited. The case form shows the fields of that category.
 */
interface KnowsCaseCategory
{
    public function caseCategory(): ?CaseCategory;
}
