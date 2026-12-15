<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'name',
        'label',
        'description',
    ];

    public static function displayLabelFor(?string $name, ?string $label): string
    {
        return $name === 'admin' ? 'Administrasi Prodi' : ($label ?? 'Pengguna');
    }

    public function getDisplayLabelAttribute(): string
    {
        return self::displayLabelFor($this->name, $this->label);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
