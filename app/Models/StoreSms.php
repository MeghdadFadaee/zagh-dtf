<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSms extends Model
{
    protected $table = 'store_sms';

    protected $guarded = ['id'];

    protected $hidden = ['recipient', 'body'];

    protected function casts(): array
    {
        return ['recipient' => 'encrypted', 'body' => 'encrypted'];
    }
}
