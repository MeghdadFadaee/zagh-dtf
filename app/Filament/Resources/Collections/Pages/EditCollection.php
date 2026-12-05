<?php

namespace App\Filament\Resources\Collections\Pages;

use App\Filament\Resources\Collections\CollectionResource;
use App\Models\Collection;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

class EditCollection extends EditRecord
{
    protected static string $resource = CollectionResource::class;

    #[Locked]
    public ?int $originalStock = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->originalStock = $this->getRecord()->stock;
    }

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $updated = DB::transaction(function () use ($record, $data): Model {
            if (array_key_exists('stock', $data)) {
                $requestedStock = filled($data['stock']) ? (int) $data['stock'] : null;
                if ($requestedStock !== $this->originalStock && ! Collection::query()->whereKey($record->id)
                    ->where('stock', $this->originalStock)->update(['stock' => $requestedStock])) {
                    throw ValidationException::withMessages(['data.stock' => __('store.admin.stock_changed')]);
                }
                unset($data['stock']);
            }

            return parent::handleRecordUpdate($record->refresh(), CollectionResource::prepareCover($data));
        });

        $this->originalStock = $updated->stock;
        $this->data['stock'] = $updated->stock;

        return $updated;
    }
}
