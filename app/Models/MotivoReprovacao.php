<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MotivoReprovacao extends Model
{
    protected $table = 'motivos_reprovacao';

    protected $fillable = [
        'codigo',
        'mensagem',
    ];

    protected function casts(): array
    {
        return [
            'despesa_id' => 'integer',
        ];
    }
}
