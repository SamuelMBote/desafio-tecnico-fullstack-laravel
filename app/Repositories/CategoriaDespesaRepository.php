<?php

namespace App\Repositories;

use App\Models\CategoriaDespesa;

class CategoriaDespesaRepository
{
    /** @return list<array{id: int, nome: string, em_uso: bool}> */
    public function listar(): array
    {
        return CategoriaDespesa::query()
            ->select(['id', 'nome'])
            ->withExists('despesas')
            ->orderBy('nome')
            ->get()
            ->map(fn (CategoriaDespesa $categoria): array => [
                'id' => $categoria->id,
                'nome' => $categoria->nome,
                'em_uso' => (bool) $categoria->despesas_exists,
            ])->all();
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    public function buscarIdsParaReferencia(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return CategoriaDespesa::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->sharedLock()
            ->pluck('id')
            ->all();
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

    public function atualizarNome(CategoriaDespesa $categoria, string $nome): void
    {
        $categoria->nome = $nome;
        $categoria->save();
    }

    public function excluir(CategoriaDespesa $categoria): void
    {
        $categoria->delete();
    }
}
