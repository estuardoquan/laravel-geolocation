<?php

namespace EQ\Laravel\Geolocation\Tests\TestModels;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Address extends \EQ\Laravel\Geolocation\Models\Address
{
    use SoftDeletes;

    protected $primaryKey = 'address_test_id';

    protected $visible = [
        'address_test_id',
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
