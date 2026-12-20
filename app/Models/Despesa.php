<?php

namespace App\Models;

use App\Enums\ResultadoDespesa;
use Illuminate\Database\Eloquent\Model;

class Despesa extends Model
{
    protected $table = 'despesas';

    protected $fillable = [
        'categoria_id',
        'descricao',
        'data_despesa',
        'valor_centavos',
        'numero_comprovante',
        'observacoes',
    ];

    protected function casts(): array
    {
        return [
            'solicitacao_reembolso_id' => 'integer',
            'categoria_id' => 'integer',
            'data_despesa' => 'date',
            'valor_centavos' => 'integer',
            'resultado' => ResultadoDespesa::class,
        ];
    }
}
