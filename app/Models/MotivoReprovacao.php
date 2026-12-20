<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function despesa(): BelongsTo
    {
        return $this->belongsTo(Despesa::class, 'despesa_id');
    }
}
