<?php

namespace App\Repositories;

use App\Models\SolicitacaoReembolso;
use Illuminate\Database\Eloquent\Collection;

class SolicitacaoReembolsoRepository
{
    /** @return Collection<int, SolicitacaoReembolso> */
    public function listarDoUsuario(int $usuarioId): Collection
    {
        return SolicitacaoReembolso::query()
            ->where('usuario_id', $usuarioId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'protocolo', 'situacao', 'total_solicitado_centavos', 'created_at', 'concluida_em']);
    }

    public function buscarOuCriarParaEdicao(int $usuarioId, string $protocolo): SolicitacaoReembolso
    {
        $agora = now();

        SolicitacaoReembolso::query()->insertOrIgnore([
            'usuario_id' => $usuarioId,
            'protocolo' => $protocolo,
            'created_at' => $agora,
            'updated_at' => $agora,
        ]);

        return SolicitacaoReembolso::query()
            ->where('usuario_id', $usuarioId)
            ->where('protocolo', $protocolo)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function salvar(SolicitacaoReembolso $solicitacao): void
    {
        $solicitacao->save();
    }
}
