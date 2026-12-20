<?php

namespace App\Services;

use App\DTOs\SalvarIdentificacaoDTO;
use App\Enums\EtapaSolicitacao;
use App\Models\SolicitacaoReembolso;
use App\Repositories\SolicitacaoReembolsoRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SolicitacaoReembolsoService
{
    public function __construct(
        private readonly SolicitacaoReembolsoRepository $solicitacaoRepository,
    ) {}

    public function gerarProtocolo(): string
    {
        return (new SolicitacaoReembolso)->newUniqueId();
    }

    /** @return Collection<int, SolicitacaoReembolso> */
    public function listar(int $usuarioId): Collection
    {
        return $this->solicitacaoRepository->listarDoUsuario($usuarioId);
    }

    public function salvarIdentificacao(SalvarIdentificacaoDTO $dados): SolicitacaoReembolso
    {
        return DB::transaction(function () use ($dados): SolicitacaoReembolso {
            $solicitacao = $this->solicitacaoRepository->buscarOuCriarParaEdicao($dados->usuarioId, $dados->protocolo);

            Gate::authorize('editar', $solicitacao);

            $solicitacao->nome_solicitante = $dados->nomeSolicitante;
            $solicitacao->cpf = $dados->cpf;
            $solicitacao->email = $dados->email;
            $solicitacao->departamento = $dados->departamento;
            $solicitacao->justificativa = $dados->justificativa;
            $solicitacao->etapa_atual = $dados->avancar
                ? EtapaSolicitacao::DESPESAS
                : EtapaSolicitacao::IDENTIFICACAO;

            $this->solicitacaoRepository->salvar($solicitacao);

            return $solicitacao;
        });
    }
}
