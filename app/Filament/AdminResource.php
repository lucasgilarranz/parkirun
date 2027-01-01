<?php

namespace App\Filament;

use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

abstract class AdminResource extends Resource
{
    // Dashboard ownership permissions must never grant CMS actions.
    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        if (! Filament::auth()->user()?->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            return Response::deny();
        }

        return parent::getAuthorizationResponse($action, $record);
    }
}
