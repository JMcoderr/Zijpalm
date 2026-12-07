<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CharitySetting extends Model
{
    public const PARTICIPANTS_LINK = 'participants_link';

    protected $fillable = [
        'name',
        'value',
    ];

    public static function participantsLink(): string
    {
        $value = static::query()->where('name', self::PARTICIPANTS_LINK)->value('value');

        return is_string($value) && $value !== ''
            ? $value
            : config('services.charity.participants_url');
    }
}
