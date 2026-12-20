<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoriaDespesa extends Model
{
    protected $table = 'categorias_despesa';

    protected $fillable = [
        'nome',
    ];
}
