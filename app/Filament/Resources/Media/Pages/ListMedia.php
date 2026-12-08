<?php

declare(strict_types=1);

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use Filament\Resources\Pages\ListRecords;

class ListMedia extends ListRecords
{
    protected static string $resource = MediaResource::class;

    /** Nothing is created here: an image arrives attached to what it illustrates. */
    protected function getHeaderActions(): array
    {
        return [];
    }
}
