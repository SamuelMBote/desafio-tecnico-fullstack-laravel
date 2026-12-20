<?php

namespace App\Services;

use App\DTOs\AnalisarSolicitacaoDTO;
use App\DTOs\ResultadoAnaliseDespesaDTO;
use App\Enums\CodigoMotivoReprovacao;
use App\Enums\ResultadoDespesa;
use App\Repositories\DespesaRepository;
use Illuminate\Support\Str;
use UnexpectedValueException;

class ProcessamentoReembolsoService
{
    private const LIMITE_DESPESA_CENTAVOS = 50_000;

    public function __construct(
        private readonly DespesaRepository $despesaRepository,
    ) {}

    /** @return list<ResultadoAnaliseDespesaDTO> */
    public function analisar(AnalisarSolicitacaoDTO $dados): array
    {
        $despesas = $this->despesaRepository->listarDaSolicitacao($dados->solicitacaoId);

        if ($despesas === []) {
            throw new UnexpectedValueException('A solicitação não possui despesas para análise.');
        }

        $comprovantes = [];

        foreach ($despesas as $despesa) {
            $comprovante = Str::trim($despesa['numero_comprovante'] ?? '');

            if (
                $despesa['valor_centavos'] === null ||
                $despesa['valor_centavos'] < 1 ||
                $despesa['data_despesa'] === null ||
                $comprovante === ''
            ) {
                throw new UnexpectedValueException('A solicitação contém uma despesa incompleta para análise.');
            }

            $comprovantes[$despesa['id']] = $comprovante;
        }

        $ocorrencias = array_count_values($comprovantes);
        $resultados = [];

        foreach ($despesas as $despesa) {
            $motivos = [];

            if ($despesa['valor_centavos'] > self::LIMITE_DESPESA_CENTAVOS) {
                $motivos[] = CodigoMotivoReprovacao::VALOR_ACIMA_LIMITE;
            }

            if ($despesa['data_despesa'] > $dados->dataReferencia) {
                $motivos[] = CodigoMotivoReprovacao::DATA_FUTURA;
            }

            if ($ocorrencias[$comprovantes[$despesa['id']]] > 1) {
                $motivos[] = CodigoMotivoReprovacao::COMPROVANTE_DUPLICADO;
            }

            $resultados[] = new ResultadoAnaliseDespesaDTO(
                despesaId: $despesa['id'],
                valorCentavos: $despesa['valor_centavos'],
                resultado: $motivos === [] ? ResultadoDespesa::APROVADA : ResultadoDespesa::REPROVADA,
                motivos: $motivos,
            );
        }

        return $resultados;
    }
}
