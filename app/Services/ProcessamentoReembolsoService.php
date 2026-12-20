<?php

namespace App\Services;

use App\DTOs\AnalisarSolicitacaoDTO;
use App\DTOs\ProcessarSolicitacaoDTO;
use App\DTOs\ResultadoAnaliseDespesaDTO;
use App\DTOs\ResultadoConsolidadoDTO;
use App\Enums\CodigoMotivoReprovacao;
use App\Enums\ResultadoDespesa;
use App\Enums\SituacaoSolicitacao;
use App\Enums\SituacaoTentativa;
use App\Repositories\DespesaRepository;
use App\Repositories\SolicitacaoReembolsoRepository;
use App\Repositories\TentativaProcessamentoRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;
use UnexpectedValueException;

class ProcessamentoReembolsoService
{
    private const LIMITE_DESPESA_CENTAVOS = 50_000;

    public function __construct(
        private readonly DespesaRepository $despesaRepository,
        private readonly SolicitacaoReembolsoRepository $solicitacaoRepository,
        private readonly TentativaProcessamentoRepository $tentativaRepository,
    ) {}

    public function processar(ProcessarSolicitacaoDTO $dados): void
    {
        $tentativa = $this->iniciarTentativa($dados);

        if ($tentativa === null) {
            return;
        }

        try {
            DB::transaction(function () use ($dados, $tentativa): void {
                $solicitacao = $this->solicitacaoRepository->buscarParaProcessamento(
                    $dados->solicitacaoId,
                    $dados->cicloProcessamento,
                );

                if ($solicitacao === null || ! $this->tentativaRepository->estaEmAndamento($tentativa['id'])) {
                    return;
                }

                $resultados = $this->analisar(new AnalisarSolicitacaoDTO(
                    solicitacaoId: $dados->solicitacaoId,
                    dataReferencia: $tentativa['data_referencia'],
                ));
                $consolidado = $this->consolidar($resultados);

                $this->despesaRepository->publicarResultados($dados->solicitacaoId, $resultados);

                $concluidaEm = now();
                $this->solicitacaoRepository->registrarConclusao($solicitacao, $consolidado, $concluidaEm);
                $this->tentativaRepository->finalizar($tentativa['id'], SituacaoTentativa::SUCESSO, $concluidaEm);
            });
        } catch (Throwable $excecao) {
            $this->registrarFalha($dados, $tentativa['id'], $excecao);

            throw $excecao;
        }
    }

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

    /** @return array{id: int, data_referencia: string}|null */
    private function iniciarTentativa(ProcessarSolicitacaoDTO $dados): ?array
    {
        return DB::transaction(function () use ($dados): ?array {
            $solicitacao = $this->solicitacaoRepository->buscarParaProcessamento(
                $dados->solicitacaoId,
                $dados->cicloProcessamento,
            );

            if ($solicitacao === null) {
                return null;
            }

            $this->solicitacaoRepository->atualizarSituacao($solicitacao, SituacaoSolicitacao::PROCESSANDO);

            return $this->tentativaRepository->iniciar(
                $dados->solicitacaoId,
                $dados->cicloProcessamento,
                now(),
            );
        });
    }

    /** @param list<ResultadoAnaliseDespesaDTO> $resultados */
    private function consolidar(array $resultados): ResultadoConsolidadoDTO
    {
        $totalAprovado = 0;
        $totalReprovado = 0;
        $quantidadeAprovada = 0;
        $quantidadeReprovada = 0;

        foreach ($resultados as $resultado) {
            if ($resultado->resultado === ResultadoDespesa::APROVADA) {
                $totalAprovado += $resultado->valorCentavos;
                $quantidadeAprovada++;
            } else {
                $totalReprovado += $resultado->valorCentavos;
                $quantidadeReprovada++;
            }
        }

        return new ResultadoConsolidadoDTO(
            totalSolicitadoCentavos: $totalAprovado + $totalReprovado,
            totalAprovadoCentavos: $totalAprovado,
            totalReprovadoCentavos: $totalReprovado,
            quantidadeAprovada: $quantidadeAprovada,
            quantidadeReprovada: $quantidadeReprovada,
        );
    }

    private function registrarFalha(ProcessarSolicitacaoDTO $dados, int $tentativaId, Throwable $excecao): void
    {
        DB::transaction(function () use ($dados, $tentativaId, $excecao): void {
            $solicitacao = $this->solicitacaoRepository->buscarParaProcessamento(
                $dados->solicitacaoId,
                $dados->cicloProcessamento,
            );

            if ($solicitacao === null || ! $this->tentativaRepository->estaEmAndamento($tentativaId)) {
                return;
            }

            $this->tentativaRepository->finalizar($tentativaId, SituacaoTentativa::FALHA, now(), $excecao::class);
            $this->solicitacaoRepository->atualizarSituacao($solicitacao, SituacaoSolicitacao::AGUARDANDO_PROCESSAMENTO);
        });
    }
}
