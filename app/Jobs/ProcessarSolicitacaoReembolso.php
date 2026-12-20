<?php

namespace App\Jobs;

use App\DTOs\ProcessarSolicitacaoDTO;
use App\Services\ProcessamentoReembolsoService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessarSolicitacaoReembolso implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $solicitacaoId,
        public readonly int $cicloProcessamento,
    ) {
        $this->onConnection('database');
        $this->onQueue('reembolsos');
        $this->beforeCommit();
    }

    public function handle(ProcessamentoReembolsoService $processamentoService): void
    {
        $processamentoService->processar(new ProcessarSolicitacaoDTO(
            solicitacaoId: $this->solicitacaoId,
            cicloProcessamento: $this->cicloProcessamento,
        ));
    }
}
