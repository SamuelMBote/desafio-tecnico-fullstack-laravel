<?php

namespace App\DTOs;

final readonly class SalvarIdentificacaoDTO
{
    public function __construct(
        public int $usuarioId,
        public string $protocolo,
        public ?string $nomeSolicitante,
        public ?string $cpf,
        public ?string $email,
        public ?string $departamento,
        public ?string $justificativa,
        public bool $avancar,
    ) {}
}
