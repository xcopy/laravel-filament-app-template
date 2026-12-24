<?php

namespace App\Providers\Filament;

use App\Filament\Commands\FileGenerators\ClusterClassGenerator;
use App\Filament\Commands\FileGenerators\Resources\Pages\ResourceCreateRecordPageClassGenerator;
use App\Filament\Commands\FileGenerators\Resources\Pages\ResourceEditRecordPageClassGenerator;
use App\Filament\Commands\FileGenerators\Resources\Pages\ResourceListRecordsPageClassGenerator;
use App\Filament\Commands\FileGenerators\Resources\Pages\ResourceViewRecordPageClassGenerator;
use App\Filament\Commands\FileGenerators\Resources\RelationManagerClassGenerator;
use App\Filament\Commands\FileGenerators\Resources\ResourceClassGenerator;
use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\RequestPasswordReset;
use App\Filament\Pages\Dashboard;
use App\Filament\Tables\Columns\UserstampColumn;
use App\Filament\Widgets\ColorsWidget;
use App\Models\Contracts\Stateful;
use App\Support\StatePermissionName;
use Asmit\ResizedColumn\ResizedColumnPlugin;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use CharrafiMed\GlobalSearchModal\GlobalSearchModalPlugin;
use Filament\Actions\Action;
use Filament\Actions\AssociateAction;
use Filament\Actions\AttachAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Commands\FileGenerators\ClusterClassGenerator as FilamentClusterClassGenerator;
use Filament\Commands\FileGenerators\Resources\Pages\ResourceCreateRecordPageClassGenerator as FilamentResourceCreateRecordPageClassGenerator;
use Filament\Commands\FileGenerators\Resources\Pages\ResourceEditRecordPageClassGenerator as FilamentResourceEditRecordPageClassGenerator;
use Filament\Commands\FileGenerators\Resources\Pages\ResourceListRecordsPageClassGenerator as FilamentResourceListRecordsPageClassGenerator;
use Filament\Commands\FileGenerators\Resources\Pages\ResourceViewRecordPageClassGenerator as FilamentResourceViewRecordPageClassGenerator;
use Filament\Commands\FileGenerators\Resources\RelationManagerClassGenerator as FilamentRelationManagerClassGenerator;
use Filament\Commands\FileGenerators\Resources\ResourceClassGenerator as FilamentResourceClassGenerator;
use Filament\Facades\Filament;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Infolists\Components\Entry;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\IconSize;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Collection;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Jenishev\Filament\Forms\Components\DescriptionTextarea;
use Jenishev\Filament\Forms\Components\NameInput;
use Jenishev\Filament\Tables\Columns\IdColumn;

class AdminPanelProvider extends PanelProvider
{
    public array $bindings = [
        FilamentClusterClassGenerator::class => ClusterClassGenerator::class,
        FilamentRelationManagerClassGenerator::class => RelationManagerClassGenerator::class,
        FilamentResourceClassGenerator::class => ResourceClassGenerator::class,
        FilamentResourceCreateRecordPageClassGenerator::class => ResourceCreateRecordPageClassGenerator::class,
        FilamentResourceEditRecordPageClassGenerator::class => ResourceEditRecordPageClassGenerator::class,
        FilamentResourceListRecordsPageClassGenerator::class => ResourceListRecordsPageClassGenerator::class,
        FilamentResourceViewRecordPageClassGenerator::class => ResourceViewRecordPageClassGenerator::class,
    ];

    public function boot(): void
    {
        FilamentTimezone::set(config('filament.timezone'));
        FilamentColor::register(Color::all());

        $this->configureStatePermissions();
        $this->configureActions();
        $this->configureFormInputs();
        $this->configurePlaceholder();
        $this->configureTable();
        $this->registerMacros();
        $this->registerRenderHooks();
    }

    protected function configureStatePermissions(): void
    {
        $manage = collect(Filament::getPanel('admin')->getResources())
            ->mapWithKeys(fn (string $resource) => [$resource => $resource::getModel()])
            ->filter(fn (string $model) => is_a($model, Stateful::class, true))
            ->map(function (string $model) {
                /** @var Stateful $model */
                $model = new $model;

                // @phpstan-ignore property.notFound
                return $model->state::instances();
            })
            ->mapWithKeys(fn (Collection $states, $resource) => [
                $resource => $states
                    // Shield will append a subject
                    ->map(fn ($state) => StatePermissionName::make($state::class))
                    ->values()
                    ->all(),
            ])
            ->all();

        config([
            'filament-shield.resources.manage' => array_merge(config('filament-shield.resources.manage'), $manage),
        ]);
    }

    protected function configureActions(): void
    {
        // defaults
        Action::configureUsing(function (Action $action) {
            $action
                ->iconSize(IconSize::Small)
                ->modalWidth(Width::ExtraLarge);
        });

        AssociateAction::configureUsing(function (AssociateAction $action) {
            $action->icon('fas-link');
        });

        DissociateAction::configureUsing(function (DissociateAction $action) {
            $action->icon('fas-link-slash');
        });

        AttachAction::configureUsing(function (AttachAction $action) {
            $action->icon('fas-paperclip');
        });

        DetachAction::configureUsing(function (DetachAction $action) {
            $action->icon('fas-xmark');
        });

        ExportAction::configureUsing(function (ExportAction $action) {
            $action
                ->label(__('Export to Excel'))
                ->color('gray')
                ->icon('fas-file-excel');
        });

        CreateAction::configureUsing(function (CreateAction $action) {
            $action
                ->icon('fas-plus')
                ->createAnother(false);
        });

        EditAction::configureUsing(function (EditAction $action) {
            $action->icon('fas-pen-to-square');
        });

        ViewAction::configureUsing(function (ViewAction $action) {
            $action->icon('fas-eye');
        });

        DeleteAction::configureUsing(function (DeleteAction $action) {
            $action->icon('fas-trash-can');
        });

        ForceDeleteAction::configureUsing(function (ForceDeleteAction $action) {
            $action->icon('fas-trash');
        });

        RestoreAction::configureUsing(function (RestoreAction $action) {
            $action->icon('fas-arrow-rotate-left');
        });
    }

    protected function configureFormInputs(): void
    {
        DescriptionTextarea::configureUsing(function (DescriptionTextarea $component) {
            $component->live(true);
            $component->rows(3);
            $component->maxLength(200);
            $component->helperText(__('Maximum length is :length characters.', ['length' => 200]));
            $component->afterStateUpdated(function (Set $set, $state) {
                $set('description', str($state ?? '')->trim()->value());
            });
        });

        NameInput::configureUsing(function (NameInput $component) {
            $component->afterStateUpdated(function (Set $set, $state) use ($component) {
                $set($component->getName(), str($state ?? '')->trim()->ucfirst()->value());
            });
        });

        SpatieMediaLibraryFileUpload::configureUsing(function (SpatieMediaLibraryFileUpload $component) {
            $config = config('media-library');

            $component
                ->acceptedFileTypes($config['allowed_file_types'])
                ->maxSize(intval($config['max_file_size'] / 1024))
                ->multiple($config['multiple'])
                ->maxFiles($config['max_files'])
                ->minFiles($config['min_files'])
                ->disk($config['disk_name'])
                ->conversionsDisk($config['disk_name'])
                ->visibility('private')
                ->downloadable()
                ->openable()
                ->deletable(false)
                ->previewable(false)
                ->reorderable(false);
        });
    }

    protected function configurePlaceholder(): void
    {
        $modifyUsing = function (Column|Entry $component) {
            $component->placeholder('—');
        };

        Column::configureUsing($modifyUsing);
        Entry::configureUsing($modifyUsing);
    }

    protected function configureTable(): void
    {
        Table::configureUsing(function (Table $table) {
            $table
                ->filtersLayout(FiltersLayout::Modal)
                ->recordActions([
                    ViewAction::make()->iconButton(),
                    EditAction::make()->iconButton(),
                ])
                ->recordActionsAlignment('start')
                ->stackedOnMobile()
                ->stickyManagerTriggerAction(
                    fn (Action $action) => $action
                        ->icon('clarity-pin-solid')
                        ->iconButton()
                        ->tooltip(__('Pin columns'))
                        ->extraAttributes(['class' => 'ms-1'])
                );
        });

        IconColumn::configureUsing(function (IconColumn $column) {
            $column->falseColor(Color::Gray);
        });

        IdColumn::configureUsing(function (IdColumn $column) {
            $column->extraHeaderAttributes(['class' => 'w-[1%]'], true);
        });
    }

    protected function registerMacros(): void
    {
        Table::macro('userstampColumns', function () {
            /** @var Table $this */ // @phpstan-ignore varTag.nativeType
            $modelClass = $this->getModel();
            $attribute = 'display_label';

            $columns = [
                UserstampColumn::make("creator.$attribute")
                    ->label(__('Created By')),
                UserstampColumn::make("editor.$attribute")
                    ->label(__('Updated By')),
            ];

            if (method_exists($modelClass, 'isSoftDeletable') && $modelClass::isSoftDeletable()) {
                $columns[] = UserstampColumn::make("destroyer.$attribute")
                    ->label(__('Deleted By'));
            }

            return $this->pushColumns($columns);
        });
    }

    protected function registerRenderHooks(): void {}

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('')
            ->brandName(config('app.name'))
            ->favicon(asset('favicon.ico'))
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login(Login::class)
            ->profile(EditProfile::class)
            ->passwordReset(RequestPasswordReset::class)
            ->emailChangeVerification()
            ->emailVerification()
            ->multiFactorAuthentication([
                EmailAuthentication::make(),
            ])
            ->databaseNotifications()
            ->databaseNotificationsPollingInterval(app()->isLocal() ? '5s' : '30s')
            ->strictAuthorization()
            ->colors([
                'primary' => Color::Indigo,
            ])
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('15rem')
            ->maxContentWidth('full')
            ->breadcrumbs(hasNavigationHierarchy: true)
            /** @link https://filamentphp.com/docs/5.x/resources/managing-relationships#read-only-mode */
            ->readOnlyRelationManagersOnResourceViewPagesByDefault(false)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\Filament\Clusters')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            // ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->navigationGroups($this->getPanelNavigationGroups())
            ->pages($this->getPanelPages())
            ->widgets($this->getPanelWidgets())
            ->middleware($this->getPanelMiddlewares())
            ->authMiddleware($this->getPanelAuthMiddlewares())
            ->plugins($this->getPanelPlugins());
    }

    protected function getPanelNavigationGroups(): array
    {
        return [
            NavigationGroup::make(__('Administration'))
                ->icon('ri-admin-line'),
        ];
    }

    protected function getPanelPages(): array
    {
        return [
            Dashboard::class,
        ];
    }

    protected function getPanelWidgets(): array
    {
        return [
            AccountWidget::class,
            ColorsWidget::class,
        ];
    }

    protected function getPanelPlugins(): array
    {
        return [
            FilamentShieldPlugin::make()
                ->navigationGroup(__('Administration'))
                ->navigationIcon('carbon-security'),
            ResizedColumnPlugin::make(),
            GlobalSearchModalPlugin::make(),
        ];
    }

    protected function getPanelMiddlewares(): array
    {
        return [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            AuthenticateSession::class,
            ShareErrorsFromSession::class,
            PreventRequestForgery::class,
            SubstituteBindings::class,
            DisableBladeIconComponents::class,
            DispatchServingFilamentEvent::class,
        ];
    }

    protected function getPanelAuthMiddlewares(): array
    {
        return [
            Authenticate::class,
        ];
    }
}
