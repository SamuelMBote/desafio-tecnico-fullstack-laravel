<?php

namespace App\Services;

use App\DTOs\ConsultarRascunhoDTO;
use App\DTOs\SalvarIdentificacaoDTO;
use App\Enums\EtapaSolicitacao;
use App\Repositories\SolicitacaoReembolsoRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class SolicitacaoReembolsoService
{
    public function __construct(
        private readonly SolicitacaoReembolsoRepository $solicitacaoRepository,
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

    public function salvarIdentificacao(SalvarIdentificacaoDTO $dados): EtapaSolicitacao
    {
        return DB::transaction(function () use ($dados): EtapaSolicitacao {
            $solicitacao = $this->solicitacaoRepository->buscarOuCriarParaEdicao($dados->usuarioId, $dados->protocolo);

            Gate::authorize('editar', $solicitacao);

            $etapa = $dados->avancar
                ? EtapaSolicitacao::DESPESAS
                : EtapaSolicitacao::IDENTIFICACAO;

            $this->solicitacaoRepository->atualizarIdentificacao($solicitacao, $dados, $etapa);

            return $etapa;
        });
    }
}
