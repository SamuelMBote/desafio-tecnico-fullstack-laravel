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
        if (! $this->pertenceAoUsuario($usuario, $solicitacao)) {
            return Response::denyAsNotFound();
        }

        return $solicitacao->situacao === SituacaoSolicitacao::RASCUNHO
            ? Response::allow()
            : Response::deny('Somente rascunhos podem ser editados.');
    }

    public function confirmar(User $usuario, SolicitacaoReembolso $solicitacao): Response
    {
        return $this->pertenceAoUsuario($usuario, $solicitacao)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function visualizar(User $usuario, SolicitacaoReembolso $solicitacao): Response
    {
        if (! $this->pertenceAoUsuario($usuario, $solicitacao)) {
            return Response::denyAsNotFound();
        }

        return $solicitacao->situacao === SituacaoSolicitacao::PROCESSADA
            ? Response::allow()
            : Response::deny('Os resultados estão disponíveis após a conclusão do processamento.');
    }

    public function reprocessar(User $usuario, SolicitacaoReembolso $solicitacao): Response
    {
        return $this->pertenceAoUsuario($usuario, $solicitacao)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    private function pertenceAoUsuario(User $usuario, SolicitacaoReembolso $solicitacao): bool
    {
        return $solicitacao->usuario_id === $usuario->id;
    }
}
