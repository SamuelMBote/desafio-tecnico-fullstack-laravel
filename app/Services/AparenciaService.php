<?php

namespace App\Services;

use App\DTOs\AtualizarAparenciaDTO;
use App\Models\User;

class AparenciaService
{
    public function atualizar(AtualizarAparenciaDTO $dados): void
    {
        $usuario = User::findOrFail($dados->usuarioId);
        $usuario->aparencia = $dados->aparencia;
        $usuario->save();
    }
}
