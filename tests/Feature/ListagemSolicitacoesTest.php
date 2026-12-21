<?php

use App\Enums\SituacaoSolicitacao;
use App\Models\SolicitacaoReembolso;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(DatabaseTransactions::class);

test('lista somente as solicitações do usuário com o nome registrado no reembolso e ordem estável', function () {
    $usuario = User::factory()->create(['name' => 'Nome da conta']);
    $antiga = SolicitacaoReembolso::factory()->for($usuario, 'usuario')->create([
        'nome_solicitante' => 'Mariana Souza',
        'created_at' => '2026-12-19 09:00:00',
    ]);
    $recente = SolicitacaoReembolso::factory()->for($usuario, 'usuario')->create([
        'nome_solicitante' => 'Rafael Silva',
        'created_at' => '2026-12-20 09:00:00',
    ]);
    $rascunho = SolicitacaoReembolso::factory()->incompleta()->for($usuario, 'usuario')->create([
        'created_at' => '2026-12-20 09:00:00',
    ]);
    SolicitacaoReembolso::factory()->create(['created_at' => '2026-12-20 10:00:00']);

    $this->actingAs($usuario)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina->component('dashboard')
            ->has('solicitacoes', 3)
            ->where('solicitacoes.0.protocolo', $rascunho->protocolo)
            ->where('solicitacoes.0.nome_solicitante', null)
            ->where('solicitacoes.1.protocolo', $recente->protocolo)
            ->where('solicitacoes.1.nome_solicitante', 'Rafael Silva')
            ->where('solicitacoes.2.protocolo', $antiga->protocolo)
            ->where('solicitacoes.2.nome_solicitante', 'Mariana Souza')
            ->where('paginacao.total_registros', 3));
});

test('filtra por situação e pelos limites inclusivos da data de criação', function (array $filtros, array $indicesEsperados) {
    $usuario = User::factory()->create();
    $solicitacoes = collect([
        ['2026-12-19 23:59:59', SituacaoSolicitacao::PROCESSADA],
        ['2026-12-20 00:00:00', SituacaoSolicitacao::PROCESSADA],
        ['2026-12-20 12:00:00', SituacaoSolicitacao::RASCUNHO],
        ['2026-12-20 23:59:59', SituacaoSolicitacao::PROCESSADA],
        ['2026-12-21 00:00:00', SituacaoSolicitacao::PROCESSADA],
    ])->map(fn (array $dados) => SolicitacaoReembolso::factory()->for($usuario, 'usuario')->create([
        'created_at' => $dados[0],
        'situacao' => $dados[1],
    ]));
    SolicitacaoReembolso::factory()->create([
        'created_at' => '2026-12-20 12:00:00',
        'situacao' => SituacaoSolicitacao::PROCESSADA,
    ]);

    $this->actingAs($usuario)->get(route('dashboard', $filtros))
        ->assertOk()
        ->assertInertia(function (Assert $pagina) use ($solicitacoes, $indicesEsperados): void {
            $pagina->has('solicitacoes', count($indicesEsperados))
                ->where('paginacao.total_registros', count($indicesEsperados));

            foreach ($indicesEsperados as $posicao => $indice) {
                $pagina->where("solicitacoes.{$posicao}.protocolo", $solicitacoes[$indice]->protocolo);
            }
        });
})->with([
    'situação' => [['situacao' => 'processada'], [4, 3, 1, 0]],
    'data inicial' => [['inicio' => '2026-12-20'], [4, 3, 2, 1]],
    'data final' => [['fim' => '2026-12-20'], [3, 2, 1, 0]],
    'período e situação' => [['situacao' => 'processada', 'inicio' => '2026-12-20', 'fim' => '2026-12-20'], [3, 1]],
    'sem resultados' => [['situacao' => 'falha', 'inicio' => '2026-12-20'], []],
]);

test('pagina os resultados filtrados em grupos de quinze e preserva os critérios', function () {
    $usuario = User::factory()->create();
    $solicitacoes = SolicitacaoReembolso::factory()->count(16)->for($usuario, 'usuario')->create([
        'situacao' => SituacaoSolicitacao::PROCESSADA,
        'created_at' => '2026-12-20 12:00:00',
    ]);
    SolicitacaoReembolso::factory()->for($usuario, 'usuario')->create([
        'situacao' => SituacaoSolicitacao::RASCUNHO,
        'created_at' => '2026-12-20 12:00:00',
    ]);
    $filtros = ['situacao' => 'processada', 'inicio' => '2026-12-20', 'fim' => '2026-12-20'];
    $this->actingAs($usuario);

    $this->get(route('dashboard', $filtros))->assertInertia(fn (Assert $pagina) => $pagina
        ->has('solicitacoes', 15)
        ->where('solicitacoes.0.protocolo', $solicitacoes->last()->protocolo)
        ->where('solicitacoes.14.protocolo', $solicitacoes[1]->protocolo)
        ->where('filtros', $filtros)
        ->where('paginacao', [
            'pagina_atual' => 1, 'total_paginas' => 2, 'total_registros' => 16,
            'primeiro_registro' => 1, 'ultimo_registro' => 15,
        ]));

    $this->get(route('dashboard', [...$filtros, 'pagina' => 2]))->assertInertia(fn (Assert $pagina) => $pagina
        ->has('solicitacoes', 1)
        ->where('solicitacoes.0.protocolo', $solicitacoes->first()->protocolo)
        ->where('filtros', $filtros)
        ->where('paginacao', [
            'pagina_atual' => 2, 'total_paginas' => 2, 'total_registros' => 16,
            'primeiro_registro' => 16, 'ultimo_registro' => 16,
        ]));

    $this->get(route('dashboard', [...$filtros, 'pagina' => 3]))
        ->assertRedirect(route('dashboard', [...$filtros, 'pagina' => 2]));
});

test('rejeita filtros inválidos com mensagens e retorno à listagem', function (array $filtros, string $campo, string $mensagem) {
    $this->actingAs(User::factory()->create())->get(route('dashboard', $filtros))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors([$campo => $mensagem]);
})->with([
    'situação' => [['situacao' => 'inexistente'], 'situacao', 'Selecione uma situação válida.'],
    'data inicial' => [['inicio' => '2026-02-30'], 'inicio', 'Informe uma data inicial válida.'],
    'data final' => [['fim' => '20/12/2026'], 'fim', 'Informe uma data final válida.'],
    'período invertido' => [['inicio' => '2026-12-21', 'fim' => '2026-12-20'], 'fim', 'A data final deve ser igual ou posterior à data inicial.'],
    'página inválida' => [['pagina' => 0], 'pagina', 'Informe uma página válida.'],
]);
