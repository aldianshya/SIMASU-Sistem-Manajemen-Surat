<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FieldKoordinat extends Model
{
    protected $table = 'field_koordinat';
    protected $fillable = ['template_id', 'field_name', 'page', 'x', 'y'];
}

