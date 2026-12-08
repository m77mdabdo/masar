<?php

declare(strict_types=1);

namespace App\Filament\Resources\Issues\Pages;

use App\Filament\Resources\Issues\IssueResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditIssue extends EditRecord
{
    protected static string $resource = IssueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Authorised by IssuePolicy::delete(), which refuses a published
            // issue: unpublish it first, and the deletion then removes
            // something nothing links to.
            DeleteAction::make(),
        ];
    }
}
