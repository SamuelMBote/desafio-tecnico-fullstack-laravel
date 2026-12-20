<?php

namespace App\Repositories;

use App\DTOs\SalvarIdentificacaoDTO;
use App\Enums\EtapaSolicitacao;
use App\Models\SolicitacaoReembolso;

class SolicitacaoReembolsoRepository
{
    public function listarDoUsuario(int $usuarioId): array
    {
        return SolicitacaoReembolso::query()
            ->where('usuario_id', $usuarioId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'protocolo', 'situacao', 'total_solicitado_centavos', 'created_at', 'concluida_em'])
            ->map(fn (SolicitacaoReembolso $solicitacao): array => [
                'id' => $solicitacao->id,
                'protocolo' => $solicitacao->protocolo,
                'created_at' => $solicitacao->created_at->toISOString(),
                'total_solicitado_centavos' => $solicitacao->total_solicitado_centavos,
                'situacao' => $solicitacao->situacao->value,
                'concluida_em' => $solicitacao->concluida_em?->toISOString(),
            ])->all();
    }

    public function buscarDoUsuario(int $usuarioId, string $protocolo, bool $bloquear = false): SolicitacaoReembolso
    {
        $consulta = SolicitacaoReembolso::query()
            ->where('usuario_id', $usuarioId)
            ->where('protocolo', $protocolo);

        if ($bloquear) {
            $consulta->lockForUpdate();
        }

        return $consulta->firstOrFail();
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

        return $this->buscarDoUsuario($usuarioId, $protocolo, bloquear: true);
    }

    public function atualizarIdentificacao(
        SolicitacaoReembolso $solicitacao,
        SalvarIdentificacaoDTO $dados,
        EtapaSolicitacao $etapa,
        ?int $totalCentavos = null,
    ): void {
        $solicitacao->nome_solicitante = $dados->nomeSolicitante;
        $solicitacao->cpf = $dados->cpf;
        $solicitacao->email = $dados->email;
        $solicitacao->departamento = $dados->departamento;
        $solicitacao->justificativa = $dados->justificativa;
        $solicitacao->etapa_atual = $etapa;

        if ($totalCentavos !== null) {
            $solicitacao->total_solicitado_centavos = $totalCentavos;
        }

        $solicitacao->save();
    }

    public function atualizarEtapaETotal(SolicitacaoReembolso $solicitacao, EtapaSolicitacao $etapa, int $totalCentavos): void
    {
        $solicitacao->etapa_atual = $etapa;
        $solicitacao->total_solicitado_centavos = $totalCentavos;

        $solicitacao->save();
    }
}
