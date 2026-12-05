<?php

namespace App\Http\Resources;

use App\Support\CaslRules;
use Illuminate\Http\Request;

class AuthUserResource extends UserResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'roles' => $this->getRoleNames()->values(),
            'permissions' => CaslRules::fromPermissions(
                $this->getAllPermissions()->pluck('name')
            ),
        ];
    }
}
