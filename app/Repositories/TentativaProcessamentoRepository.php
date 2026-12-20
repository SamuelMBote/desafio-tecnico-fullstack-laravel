<?php

namespace App\Repositories;

use App\Enums\SituacaoTentativa;
use App\Models\TentativaProcessamento;
use Carbon\CarbonInterface;
use UnexpectedValueException;

class TentativaProcessamentoRepository
{
    /**
     * @return array{id: int, data_referencia: string}
     */
    public function iniciar(int $solicitacaoId, int $ciclo, CarbonInterface $inicio): array
    {
        $consulta = TentativaProcessamento::query()
            ->where('solicitacao_reembolso_id', $solicitacaoId)
            ->where('ciclo', $ciclo);

        (clone $consulta)
            ->where('situacao', SituacaoTentativa::EM_ANDAMENTO->value)
            ->update([
                'situacao' => SituacaoTentativa::INTERROMPIDA->value,
                'finalizada_em' => $inicio,
                'erro' => 'Tentativa substituída antes da conclusão.',
            ]);

        $tentativa = new TentativaProcessamento([
            'ciclo' => $ciclo,
            'numero_tentativa' => ((int) $consulta->max('numero_tentativa')) + 1,
            'situacao' => SituacaoTentativa::EM_ANDAMENTO,
            'data_referencia' => $inicio->toDateString(),
            'iniciada_em' => $inicio,
        ]);
        $tentativa->solicitacao_reembolso_id = $solicitacaoId;
        $tentativa->save();

        return [
            'id' => $tentativa->id,
            'data_referencia' => $tentativa->data_referencia->toDateString(),
        ];
    }

    public function estaEmAndamento(int $tentativaId): bool
    {
        return TentativaProcessamento::query()
            ->whereKey($tentativaId)
            ->where('situacao', SituacaoTentativa::EM_ANDAMENTO->value)
            ->exists();
    }

    public function finalizar(
        int $tentativaId,
        SituacaoTentativa $situacao,
        CarbonInterface $finalizadaEm,
        ?string $erro = null,
    ): void {
        $atualizadas = TentativaProcessamento::query()
            ->whereKey($tentativaId)
            ->where('situacao', SituacaoTentativa::EM_ANDAMENTO->value)
            ->update([
                'situacao' => $situacao->value,
                'finalizada_em' => $finalizadaEm,
                'erro' => $erro,
            ]);

        if ($atualizadas !== 1) {
            throw new UnexpectedValueException('A tentativa de processamento não está mais em andamento.');
        }
    }
}
