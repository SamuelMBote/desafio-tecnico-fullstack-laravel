<?php

namespace App\Jobs;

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

    /**
     * Até a implementação da análise, devolve o Job à fila sem concluí-lo.
     * O worker deve permanecer parado durante este incremento.
     */
    public function handle(): void
    {
        $this->release(60);
    }
}
