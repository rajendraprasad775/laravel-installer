<?php

namespace RkLabs\Installer\Contracts;

/**
 * Creates the first admin account on the installer's admin step.
 *
 * Bind your own implementation via config('installer.admin.creator') when the
 * default (one row on a model) is not enough, e.g. roles or a team record.
 */
interface CreatesAdmin
{
    /**
     * True once an admin account exists; the admin step is then skipped.
     */
    public function exists(): bool;

    /**
     * @param  array{name: string, email: string, password: string}  $data  Plain password; hash it.
     */
    public function create(array $data): void;
}
