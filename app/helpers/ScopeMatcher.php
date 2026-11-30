<?php

final class ScopeMatcher
{
    public static function matchingScopeId(string $target, array $scopes): ?int
    {
        $target = trim($target);
        $scopeId = null;

        foreach ($scopes as $scope) {
            if (trim($scope['target']) !== $target) {
                continue;
            }

            if ((int) $scope['is_excluded'] === 1) {
                return null;
            }

            if ((int) $scope['is_locked'] === 1) {
                $scopeId ??= (int) $scope['scope_id'];
            }
        }

        return $scopeId;
    }
}
