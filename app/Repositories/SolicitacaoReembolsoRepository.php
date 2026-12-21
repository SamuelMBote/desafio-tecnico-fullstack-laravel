<?php

namespace App\Repositories;

use App\DTOs\ResultadoConsolidadoDTO;
use App\DTOs\SalvarIdentificacaoDTO;
use App\Enums\EtapaSolicitacao;
use App\Enums\SituacaoSolicitacao;
use App\Models\SolicitacaoReembolso;
use Carbon\CarbonInterface;

class SolicitacaoReembolsoRepository
{
    public function listarDoUsuario(int $usuarioId): array
    {
        return SolicitacaoReembolso::query()
            ->where('usuario_id', $usuarioId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'protocolo', 'situacao', 'ciclo_processamento', 'total_solicitado_centavos', 'created_at', 'concluida_em'])
            ->map(fn (SolicitacaoReembolso $solicitacao): array => [
                'id' => $solicitacao->id,
                'protocolo' => $solicitacao->protocolo,
                'created_at' => $solicitacao->created_at->toISOString(),
                'total_solicitado_centavos' => $solicitacao->total_solicitado_centavos,
                'situacao' => $solicitacao->situacao->value,
                'ciclo_processamento' => $solicitacao->ciclo_processamento,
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

    public function dadosIdentificacao(SolicitacaoReembolso $solicitacao): array
    {
        return $solicitacao->only([
            'nome_solicitante', 'cpf', 'email', 'departamento', 'justificativa',
        ]);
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

    public function registrarConfirmacao(SolicitacaoReembolso $solicitacao, int $totalCentavos): void
    {
        $solicitacao->situacao = SituacaoSolicitacao::AGUARDANDO_PROCESSAMENTO;
        $solicitacao->enviada_em = now();
        $solicitacao->ciclo_processamento = 1;
        $solicitacao->total_solicitado_centavos = $totalCentavos;
        $this->limparResultado($solicitacao);

        $solicitacao->save();
    }

    public function registrarReprocessamento(SolicitacaoReembolso $solicitacao): void
    {
        $solicitacao->ciclo_processamento++;
        $solicitacao->situacao = SituacaoSolicitacao::AGUARDANDO_PROCESSAMENTO;
        $this->limparResultado($solicitacao);

        $solicitacao->save();
    }

    private function limparResultado(SolicitacaoReembolso $solicitacao): void
    {
        $solicitacao->total_aprovado_centavos = null;
        $solicitacao->total_reprovado_centavos = null;
        $solicitacao->quantidade_aprovada = null;
        $solicitacao->quantidade_reprovada = null;
        $solicitacao->concluida_em = null;
    }

    public function buscarParaProcessamento(int $solicitacaoId, int $ciclo): ?SolicitacaoReembolso
    {
        return SolicitacaoReembolso::query()
            ->whereKey($solicitacaoId)
            ->where('ciclo_processamento', $ciclo)
            ->whereIn('situacao', [
                SituacaoSolicitacao::AGUARDANDO_PROCESSAMENTO->value,
                SituacaoSolicitacao::PROCESSANDO->value,
            ])
            ->lockForUpdate()
            ->first();
    }

    public function atualizarSituacao(SolicitacaoReembolso $solicitacao, SituacaoSolicitacao $situacao): void
    {
        $solicitacao->situacao = $situacao;
        $solicitacao->save();
    }

    public function registrarConclusao(
        SolicitacaoReembolso $solicitacao,
        ResultadoConsolidadoDTO $resultado,
        CarbonInterface $concluidaEm,
    ): void {
        $solicitacao->total_solicitado_centavos = $resultado->totalSolicitadoCentavos;
        $solicitacao->total_aprovado_centavos = $resultado->totalAprovadoCentavos;
        $solicitacao->total_reprovado_centavos = $resultado->totalReprovadoCentavos;
        $solicitacao->quantidade_aprovada = $resultado->quantidadeAprovada;
        $solicitacao->quantidade_reprovada = $resultado->quantidadeReprovada;
        $solicitacao->concluida_em = $concluidaEm;
        $solicitacao->situacao = SituacaoSolicitacao::PROCESSADA;

        $solicitacao->save();
    }
}
