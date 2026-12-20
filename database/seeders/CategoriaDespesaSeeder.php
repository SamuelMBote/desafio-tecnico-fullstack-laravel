<?php

namespace Database\Seeders;

use App\Models\CategoriaDespesa;
use Illuminate\Database\Seeder;

class CategoriaDespesaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            'Alimentação',
            'Transporte',
            'Hospedagem',
            'Material de escritório',
            'Outros',
        ];

        $agora = now();

        CategoriaDespesa::query()->insertOrIgnore(array_map(fn (string $nome) => [
            'nome' => $nome,
            'created_at' => $agora,
            'updated_at' => $agora,
        ], $categorias));
    }
}
