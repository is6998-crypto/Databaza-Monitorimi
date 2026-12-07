<?php

namespace App\Filament\Admin\Resources\Cases\Pages;

use App\Enums\CaseCategory;
use App\Enums\CaseType;
use App\Filament\Admin\Actions\TableActions;
use App\Filament\Admin\Concerns\HasSavedFilters;
use App\Filament\Admin\Resources\Cases\CourtCaseResource;
use App\Services\Export\ExportColumns;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCourtCases extends ListRecords
{
    use HasSavedFilters;

    protected static string $resource = CourtCaseResource::class;

    public static function savedFilterKey(): string
    {
        return 'cases';
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->savedFilterActions(),
            TableActions::exportFiltered('cases', fn (): array => ExportColumns::cases(), ExportColumns::caseRelations()),
            CreateAction::make(),
        ];
    }

    /**
     * One tab per kind of case (criminal, civil, administrative, commercial), with the number the user can see.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $counts = CourtCaseResource::getEloquentQuery()->toBase()->reorder()
            ->selectRaw('cases.type, count(*) as aggregate')
            ->groupBy('cases.type')
            ->pluck('aggregate', 'type');

        $tabs = ['all' => Tab::make(__('cases.tabs.all'))];

        foreach (CaseCategory::cases() as $category) {
            $count = (int) collect($category->types())->sum(fn (CaseType $type): int => (int) ($counts[$type->value] ?? 0));

            $tabs[$category->value] = Tab::make($category->getLabel())
                ->icon($category->getIcon())
                ->badge($count > 0 ? (string) $count : null)
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('cases.type', $category->typeValues()));
        }

        return $tabs;
    }
}
