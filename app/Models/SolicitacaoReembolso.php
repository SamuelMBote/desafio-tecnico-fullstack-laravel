<?php

namespace App\Models;

use App\Enums\EtapaSolicitacao;
use App\Enums\SituacaoSolicitacao;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class SolicitacaoReembolso extends Model
{
    use HasUlids;

    protected $table = 'solicitacoes_reembolso';

    protected $fillable = [
        'nome_solicitante',
        'cpf',
        'email',
        'departamento',
        'justificativa',
    ];

    protected $attributes = [
        'situacao' => SituacaoSolicitacao::RASCUNHO->value,
        'etapa_atual' => EtapaSolicitacao::IDENTIFICACAO->value,
        'ciclo_processamento' => 0,
        'total_solicitado_centavos' => 0,
    ];

    public function uniqueIds(): array
    {
        return ['protocolo'];
    }

    protected function casts(): array
    {
        return [
            'usuario_id' => 'integer',
            'situacao' => SituacaoSolicitacao::class,
            'etapa_atual' => EtapaSolicitacao::class,
            'ciclo_processamento' => 'integer',
            'total_solicitado_centavos' => 'integer',
            'total_aprovado_centavos' => 'integer',
            'total_reprovado_centavos' => 'integer',
            'quantidade_aprovada' => 'integer',
            'quantidade_reprovada' => 'integer',
            'enviada_em' => 'datetime',
            'concluida_em' => 'datetime',
        ];
    }
}
