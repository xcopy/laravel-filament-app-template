<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

#[Description('Create a Filament resource for a taxonomy type.')]
#[Signature('app:make-taxonomy-resource {name : The taxonomy type (e.g. country)}')]
class MakeTaxonomyResourceCommand extends Command
{
    public function handle(): int
    {
        $name = $this->argument('name');

        if (! is_string($name) || preg_match('/\A[A-Za-z][A-Za-z0-9]*(?:[\s_-]+[A-Za-z0-9]+)*\z/', $name) !== 1) {
            $this->error('The taxonomy type may only contain letters, numbers, spaces, hyphens, and underscores.');

            return self::FAILURE;
        }

        $singularName = Str::studly(Str::snake($name));
        $pluralName = Str::plural($singularName);
        $resourceDirectory = app_path("Filament/Clusters/Taxonomy/Resources/{$pluralName}");
        $pageDirectory = "{$resourceDirectory}/Pages";
        $resourcePath = "{$resourceDirectory}/{$singularName}Resource.php";
        $pagePath = "{$pageDirectory}/List{$pluralName}.php";

        if (File::exists($resourcePath) || File::exists($pagePath)) {
            $this->error("The {$pluralName} taxonomy resource already exists.");

            return self::FAILURE;
        }

        $resourceContents = sprintf(<<<'PHP'
            <?php

            namespace App\Filament\Clusters\Taxonomies\Resources\%1$s;

            use App\Filament\Clusters\Taxonomies\Resources\%1$s\Pages\List%1$s;
            use App\Filament\Clusters\Taxonomies\Resources\Taxonomies\TaxonomyResource;
            use App\Models\%2$s;

            class %2$sResource extends TaxonomyResource
            {
                protected static ?string $model = %2$s::class;

                // protected static ?int $navigationSort = null;

                public static function getPages(): array
                {
                    return [
                        'index' => List%1$s::route('/'),
                    ];
                }
            }
            PHP,
            $pluralName,
            $singularName
        );

        $pageContents = sprintf(<<<'PHP'
            <?php

            namespace App\Filament\Clusters\Taxonomies\Resources\%1$s\Pages;

            use App\Filament\Clusters\Taxonomies\Resources\%1$s\%2$sResource;
            use App\Filament\Clusters\Taxonomies\Resources\Taxonomies\Pages\ListTaxonomies;

            class List%1$s extends ListTaxonomies
            {
                protected static string $resource = %2$sResource::class;
            }
            PHP,
            $pluralName,
            $singularName,
        );

        File::ensureDirectoryExists($pageDirectory);

        if (File::put($resourcePath, $resourceContents) === false) {
            $this->error("Unable to create {$resourcePath}.");

            return self::FAILURE;
        }

        if (File::put($pagePath, $pageContents) === false) {
            $this->error("Unable to create {$pagePath}.");

            return self::FAILURE;
        }

        $this->info("Created the {$pluralName} taxonomy resource.");

        return self::SUCCESS;
    }
}
