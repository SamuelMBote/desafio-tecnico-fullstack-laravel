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
    ciclo_processamento: number;
    concluida_em: string | null;
    url?: string | null;
};

export type IdentificacaoSolicitante = {
    nome_solicitante: string | null;
    cpf: string | null;
    email: string | null;
    departamento: string | null;
    justificativa: string | null;
};

export type DespesaEmEdicao = {
    chave: number;
    id: number | null;
    categoria_id: number | null;
    descricao: string;
    data_despesa: string;
    valor: string;
    numero_comprovante: string;
    observacoes: string;
};

export type CategoriaDespesa = {
    id: number;
    nome: string;
    em_uso: boolean;
};

export type DespesaPersistida = {
    id: number;
    categoria_id: number | null;
    categoria_nome: string | null;
    descricao: string | null;
    data_despesa: string | null;
    valor_centavos: number | null;
    numero_comprovante: string | null;
    observacoes: string | null;
};
