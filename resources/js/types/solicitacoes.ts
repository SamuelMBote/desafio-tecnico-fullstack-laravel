export type SituacaoSolicitacao =
    | 'rascunho'
    | 'aguardando_processamento'
    | 'processando'
    | 'processada'
    | 'falha';

export type SolicitacaoResumo = {
    id: number;
    protocolo: string;
    created_at: string;
    total_solicitado_centavos: number;
    situacao: SituacaoSolicitacao;
    concluida_em: string | null;
    url?: string | null;
};
