<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Gera um slug único a partir do nome ao criar o registro.
 * O slug não muda quando o nome é editado, para não quebrar links existentes.
 */
trait HasSlug
{
    protected static function bootHasSlug(): void
    {
        static::creating(function (self $model) {
            $model->slug ??= static::uniqueSlug($model->name);
        });
    }

    private static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;

        for ($suffix = 2; static::where('slug', $slug)->exists(); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }
}
