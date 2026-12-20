<?php

namespace App\Http\Controllers;

use App\DTOs\SalvarIdentificacaoDTO;
use App\Enums\EtapaSolicitacao;
use App\Enums\SituacaoSolicitacao;
use App\Http\Requests\SalvarIdentificacaoRequest;
use App\Models\CategoriaDespesa;
use App\Models\SolicitacaoReembolso;
use App\Services\CategoriaDespesaService;
use App\Services\SolicitacaoReembolsoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SolicitacaoReembolsoController extends Controller
{
    public function __construct(
        private readonly SolicitacaoReembolsoService $solicitacaoService,
        private readonly CategoriaDespesaService $categoriaService,
    ) {}

    public function listar(Request $request): Response
    {
        return Inertia::render('dashboard', [
            'solicitacoes' => $this->solicitacaoService->listar($request->user()->id)
                ->map(fn (SolicitacaoReembolso $solicitacao): array => [
                    'id' => $solicitacao->id,
                    'protocolo' => $solicitacao->protocolo,
                    'created_at' => $solicitacao->created_at->toISOString(),
                    'total_solicitado_centavos' => $solicitacao->total_solicitado_centavos,
                    'situacao' => $solicitacao->situacao->value,
                    'concluida_em' => $solicitacao->concluida_em?->toISOString(),
                    'url' => $solicitacao->situacao === SituacaoSolicitacao::RASCUNHO
                        ? route('solicitacoes.continuar', $solicitacao->protocolo)
                        : null,
                ]),
        ]);
    }

    public function nova(Request $request): Response
    {
        return Inertia::render('solicitacoes/nova', [
            'protocolo' => $this->solicitacaoService->gerarProtocolo(),
            'identificacao' => [
                'nome_solicitante' => $request->user()->name,
                'cpf' => null,
                'email' => $request->user()->email,
                'departamento' => null,
                'justificativa' => null,
            ],
        ]);
    }

    public function identificacao(SolicitacaoReembolso $solicitacao): Response
    {
        Gate::authorize('editar', $solicitacao);

        return Inertia::render('solicitacoes/nova', [
            'protocolo' => $solicitacao->protocolo,
            'editando' => true,
            'identificacao' => $solicitacao->only([
                'nome_solicitante', 'cpf', 'email', 'departamento', 'justificativa',
            ]),
        ]);
    }

    public function salvarIdentificacao(SalvarIdentificacaoRequest $request, string $protocolo): RedirectResponse
    {
        $dados = new SalvarIdentificacaoDTO(
            usuarioId: $request->user()->id,
            protocolo: strtolower($protocolo),
            nomeSolicitante: $request->validated('nome_solicitante'),
            cpf: $request->validated('cpf'),
            email: $request->validated('email'),
            departamento: $request->validated('departamento'),
            justificativa: $request->validated('justificativa'),
            avancar: $request->validated('acao') === 'avancar',
        );

        $solicitacao = $this->solicitacaoService->salvarIdentificacao($dados);

        return $solicitacao->etapa_atual === EtapaSolicitacao::DESPESAS
            ? to_route('solicitacoes.despesas', $solicitacao->protocolo)
            : to_route('dashboard');
    }

    public function continuar(SolicitacaoReembolso $solicitacao): RedirectResponse
    {
        Gate::authorize('editar', $solicitacao);

        return to_route(
            $solicitacao->etapa_atual === EtapaSolicitacao::IDENTIFICACAO
                ? 'solicitacoes.identificacao'
                : 'solicitacoes.despesas',
            $solicitacao->protocolo,
        );
    }

    public function despesas(SolicitacaoReembolso $solicitacao): Response|RedirectResponse
    {
        Gate::authorize('editar', $solicitacao);

        if ($solicitacao->etapa_atual === EtapaSolicitacao::IDENTIFICACAO) {
            return to_route('solicitacoes.identificacao', $solicitacao->protocolo);
        }

        return Inertia::render('solicitacoes/despesas', [
            'protocolo' => $solicitacao->protocolo,
            'categorias' => $this->categoriaService->listar()
                ->map(fn (CategoriaDespesa $categoria): array => [
                    'id' => $categoria->id,
                    'nome' => $categoria->nome,
                    'em_uso' => (bool) $categoria->despesas_exists,
                ]),
        ]);
    }
}
