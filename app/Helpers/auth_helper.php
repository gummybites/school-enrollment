<?php

/** The signed-in user, re-read each time so deactivation takes effect at once. */
function current_user(): ?array
{
    $id = session('user_id');

    return $id === null ? null : db_connect()->table('users')->where(['id' => $id, 'is_active' => 1])->get()->getRowArray();
}

function has_role(string ...$roles): bool
{
    return in_array(current_user()['role'] ?? null, $roles, true);
}
