<?php

namespace App\Repositories;

use App\Models\CategoriaDespesa;
use Illuminate\Database\Eloquent\Collection;

class CategoriaDespesaRepository
{
    /** @return Collection<int, CategoriaDespesa> */
    public function listar(): Collection
    {
        return CategoriaDespesa::query()
            ->select(['id', 'nome'])
            ->withExists('despesas')
            ->orderBy('nome')
            ->get();
    }

    public function buscarParaEdicao(int $categoriaId): CategoriaDespesa
    {
        return CategoriaDespesa::query()
            ->lockForUpdate()
            ->findOrFail($categoriaId);
    }

    public function estaEmUso(CategoriaDespesa $categoria): bool
    {
        return $categoria->despesas()->exists();
    }

    public function criar(string $nome): CategoriaDespesa
    {
        return CategoriaDespesa::create(['nome' => $nome]);
    }

    public function salvar(CategoriaDespesa $categoria): void
    {
        $categoria->save();
    }

    public function excluir(CategoriaDespesa $categoria): void
    {
        $categoria->delete();
    }
}
