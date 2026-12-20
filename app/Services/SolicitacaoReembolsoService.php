<?php

namespace App\Services;

use App\DTOs\ConsultarRascunhoDTO;
use App\DTOs\SalvarIdentificacaoDTO;
use App\Enums\AcaoIdentificacao;
use App\Enums\EtapaSolicitacao;
use App\Repositories\DespesaRepository;
use App\Repositories\SolicitacaoReembolsoRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SolicitacaoReembolsoService
{
    public const LIMITE_TOTAL_CENTAVOS = 999_999_999_999;

    public function __construct(
        private readonly SolicitacaoReembolsoRepository $solicitacaoRepository,
        private readonly DespesaRepository $despesaRepository,
    ) {}

    public function gerarProtocolo(): string
    {
        return strtolower((string) Str::ulid());
    }

    public function listar(int $usuarioId): array
    {
        return $this->solicitacaoRepository->listarDoUsuario($usuarioId);
    }

    public function consultarRascunho(ConsultarRascunhoDTO $dados): array
    {
        $solicitacao = $this->solicitacaoRepository->buscarDoUsuario($dados->usuarioId, $dados->protocolo);

        Gate::authorize('editar', $solicitacao);

        return [
            'id' => $solicitacao->id,
            'protocolo' => $solicitacao->protocolo,
            'etapa_atual' => $solicitacao->etapa_atual,
            'total_solicitado_centavos' => $solicitacao->total_solicitado_centavos,
            'identificacao' => $solicitacao->only([
                'nome_solicitante', 'cpf', 'email', 'departamento', 'justificativa',
            ]),
        ];
    }

    public function consultarIdentificacao(ConsultarRascunhoDTO $dados): array
    {
        $rascunho = $this->consultarRascunho($dados);

        return [
            ...$rascunho,
            'revisao_disponivel' => $this->totalDespesasCompletas($rascunho['id']) !== null,
        ];
    }

    public function salvarIdentificacao(SalvarIdentificacaoDTO $dados): EtapaSolicitacao
    {
        return DB::transaction(function () use ($dados): EtapaSolicitacao {
            $solicitacao = $this->solicitacaoRepository->buscarOuCriarParaEdicao($dados->usuarioId, $dados->protocolo);

            Gate::authorize('editar', $solicitacao);

            $etapa = match ($dados->acao) {
                AcaoIdentificacao::AVANCAR => EtapaSolicitacao::DESPESAS,
                AcaoIdentificacao::SALVAR => EtapaSolicitacao::IDENTIFICACAO,
                AcaoIdentificacao::REVISAR => EtapaSolicitacao::REVISAO,
            };

            $totalCentavos = null;

            if ($etapa === EtapaSolicitacao::REVISAO) {
                $totalCentavos = $this->totalDespesasCompletas($solicitacao->id);

                if ($totalCentavos === null) {
                    throw ValidationException::withMessages([
                        'acao' => 'Complete as despesas antes de avançar para a revisão.',
                    ]);
                }
            }

            $this->solicitacaoRepository->atualizarIdentificacao($solicitacao, $dados, $etapa, $totalCentavos);

            return $etapa;
        });
    }

    private function totalDespesasCompletas(int $solicitacaoId): ?int
    {
        $despesas = $this->despesaRepository->listarDaSolicitacao($solicitacaoId);

        if ($despesas === []) {
            return null;
        }

        $total = 0;

        foreach ($despesas as $despesa) {
            $valor = $despesa['valor_centavos'];

            if (
                $despesa['categoria_id'] === null ||
                Str::trim($despesa['descricao'] ?? '') === '' ||
                $despesa['data_despesa'] === null ||
                Str::trim($despesa['numero_comprovante'] ?? '') === '' ||
                $valor === null ||
                $valor < 1 ||
                $valor > self::LIMITE_TOTAL_CENTAVOS - $total
            ) {
                return null;
            }

            $total += $valor;
        }

        return $total;
    }
}
