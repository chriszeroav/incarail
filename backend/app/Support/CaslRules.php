<?php

namespace App\Support;

use Illuminate\Support\Collection;

final class CaslRules
{
    /**
     * @param  Collection<int, string>  $permissionNames
     * @return list<array{action: string, subject: string}>
     */
    public static function fromPermissions(Collection $permissionNames): array
    {
        return $permissionNames
            ->map(function (string $name): array {
                [$subject, $action] = explode('.', $name, 2);

                return ['action' => $action, 'subject' => $subject];
            })
            ->values()
            ->all();
    }
}
