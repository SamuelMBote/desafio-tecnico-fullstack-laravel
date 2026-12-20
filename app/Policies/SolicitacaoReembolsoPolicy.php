<?php

namespace App\Policies;

use App\Enums\SituacaoSolicitacao;
use App\Models\SolicitacaoReembolso;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SolicitacaoReembolsoPolicy
{
    public function editar(User $usuario, SolicitacaoReembolso $solicitacao): Response
    {
        if ($solicitacao->usuario_id !== $usuario->id) {
            return Response::denyAsNotFound();
        }

        return $solicitacao->situacao === SituacaoSolicitacao::RASCUNHO
            ? Response::allow()
            : Response::deny('Somente rascunhos podem ser editados.');
    }
}
