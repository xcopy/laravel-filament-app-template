<?php

namespace App\Filament\Clusters\Geography\Resources\Locations\Pages;

use App\Filament\Clusters\Geography\Resources\Locations\LocationResource;
use App\Filament\Pages\Resources\ListRecords;
use App\Models\Location;
use App\Support\SimilarLocations;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Livewire\Attributes\On;

class ListLocations extends ListRecords
{
    protected static string $resource = LocationResource::class;

    public ?array $pendingLocation = null;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->before(function (CreateAction $action, array $data): void {
                    $similar = SimilarLocations::for($data);

                    if ($similar->isEmpty()) {
                        return;
                    }

                    $this->pendingLocation = $data;

                    Notification::make()
                        ->warning()
                        ->title(__('Similar locations already exist'))
                        ->body(__('Possibly you meant: :names', ['names' => $similar->implode(', ')]))
                        ->persistent()
                        ->actions([
                            Action::make('createAnyway')
                                ->label(__('Create anyway'))
                                ->button()
                                ->color('warning')
                                ->dispatch('create-anyway')
                                ->close(),
                            Action::make('cancel')
                                ->label(__('Cancel'))
                                ->color('gray')
                                ->close(),
                        ])
                        ->send();

                    $action->halt();
                }),
        ];
    }

    #[On('create-anyway')]
    public function createAnyway(): void
    {
        if ($this->pendingLocation === null) {
            return;
        }

        Location::create($this->pendingLocation);

        $this->pendingLocation = null;

        $this->unmountAction();

        Notification::make()
            ->success()
            ->title(__('Location created'))
            ->send();
    }
}
