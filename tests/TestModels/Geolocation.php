<?php

namespace EQ\LaravelGeolocation\Tests\TestModels;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Geolocation extends \EQ\LaravelGeolocation\Models\Geolocation
{
    use SoftDeletes;

    protected $primaryKey = 'geolocation_test_id';

    protected $visible = [
        'geolocation_test_id',
        // 'name',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(static function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = Str::uuid()->toString();
            }
        });
    }

    public function getIncrementing(): bool
    {
        return false;
    }

    public function getKeyType(): string
    {
        return 'string';
    }
}
