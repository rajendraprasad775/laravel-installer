<?php

namespace RkLabs\Installer\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use RkLabs\Installer\Contracts\CreatesAdmin;

/**
 * Default admin creator: one row on config('installer.admin.model') with name, email,
 * hashed password and config('installer.admin.attributes').
 *
 * "exists" looks for a row with those attributes (e.g. is_super_admin = true), or
 * any row when no attributes are set.
 */
class ModelAdminCreator implements CreatesAdmin
{
    public function exists(): bool
    {
        $query = $this->model()->newQuery();

        foreach ($this->attributes() as $column => $value) {
            if (is_scalar($value) || $value === null) {
                $query->where($column, $value);
            }
        }

        return $query->exists();
    }

    public function create(array $data): void
    {
        $model = $this->model();

        $model->forceFill(array_merge($this->attributes(), [
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]))->save();
    }

    protected function model(): Model
    {
        $class = (string) config('installer.admin.model', 'App\\Models\\User');

        return new $class;
    }

    /**
     * @return array<string, mixed>
     */
    protected function attributes(): array
    {
        return (array) config('installer.admin.attributes', []);
    }
}
