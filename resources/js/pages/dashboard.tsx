import { Head, Link, usePage } from '@inertiajs/react';
import {
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    CircleAlert,
    Eye,
    Filter,
    PencilLine,
    Plus,
    ReceiptText,
    X,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import BotaoReprocessarSolicitacao from '@/components/botao-reprocessar-solicitacao';
import SeletorData from '@/components/seletor-data';
import { Alert, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes';
import { nova } from '@/routes/solicitacoes';
import type {
    BreadcrumbItem,
    SituacaoSolicitacao,
    SolicitacaoResumo,
} from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Minhas solicitações', href: dashboard() },
];

const situacoes = {
    rascunho: {
        rotulo: 'Rascunho',
        classe: 'border-border bg-muted text-muted-foreground',
    },
    aguardando_processamento: {
        rotulo: 'Aguardando processamento',
        classe: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300',
    },
    processando: {
        rotulo: 'Processando',
        classe: 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-900 dark:bg-sky-950/60 dark:text-sky-300',
    },
    processada: {
        rotulo: 'Processada',
        classe: 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300',
    },
    falha: {
        rotulo: 'Falha',
        classe: 'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950/60 dark:text-red-300',
    },
} satisfies Record<SituacaoSolicitacao, { rotulo: string; classe: string }>;

type Filtros = {
    situacao: SituacaoSolicitacao | 'todas';
    inicio: string;
    fim: string;
};

const filtrosIniciais: Filtros = { situacao: 'todas', inicio: '', fim: '' };
const registrosPorPagina = 15;
const fusoHorario = 'America/Sao_Paulo';

const formatadorData = new Intl.DateTimeFormat('pt-BR', {
    dateStyle: 'short',
    timeZone: fusoHorario,
});
const formatadorDataCivil = new Intl.DateTimeFormat('sv-SE', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    timeZone: fusoHorario,
});
const formatadorMoeda = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
});

function SolicitacaoLinha({ solicitacao }: { solicitacao: SolicitacaoResumo }) {
    const situacao = situacoes[solicitacao.situacao];
    const rascunho = solicitacao.situacao === 'rascunho';
    const IconeAcao = rascunho ? PencilLine : Eye;
    const rotuloAcao = rascunho ? 'Continuar' : 'Ver detalhes';

    return (
        <tr className="transition-colors hover:bg-muted/40">
            <td className="px-5 py-4 font-mono text-xs font-medium">
                {solicitacao.protocolo}
            </td>
            <td className="px-4 py-4 whitespace-nowrap text-muted-foreground">
                {formatadorData.format(new Date(solicitacao.created_at))}
            </td>
            <td className="px-4 py-4 text-right font-medium whitespace-nowrap tabular-nums">
                {formatadorMoeda.format(
                    solicitacao.total_solicitado_centavos / 100,
                )}
            </td>
            <td className="px-4 py-4">
                <Badge variant="outline" className={situacao.classe}>
                    <span
                        aria-hidden="true"
                        className="size-1.5 rounded-full bg-current"
                    />
                    {situacao.rotulo}
                </Badge>
            </td>
            <td className="px-4 py-4 whitespace-nowrap text-muted-foreground">
                {solicitacao.concluida_em
                    ? formatadorData.format(new Date(solicitacao.concluida_em))
                    : '—'}
            </td>
            <td className="px-5 py-4 text-right">
                {solicitacao.situacao === 'falha' ? (
                    <BotaoReprocessarSolicitacao
                        protocolo={solicitacao.protocolo}
                        cicloProcessamento={solicitacao.ciclo_processamento}
                    />
                ) : solicitacao.url ? (
                    <Button variant="ghost" size="sm" asChild>
                        <Link href={solicitacao.url}>
                            <IconeAcao />
                            {rotuloAcao}
                        </Link>
                    </Button>
                ) : (
                    <Button variant="ghost" size="sm" disabled>
                        <IconeAcao />
                        {rotuloAcao}
                    </Button>
                )}
            </td>
        </tr>
    );
}

type Props = {
    solicitacoes?: SolicitacaoResumo[];
    mensagemConfirmacao?: string | null;
};

export default function MinhasSolicitacoes({
    solicitacoes = [],
    mensagemConfirmacao,
}: Props) {
    const { errors } = usePage().props;
    const erroReprocessamento =
        errors.reprocessamento ?? errors.ciclo_processamento;
    const [filtros, setFiltros] = useState<Filtros>(filtrosIniciais);
    const [filtrosAplicados, setFiltrosAplicados] =
        useState<Filtros>(filtrosIniciais);
    const [pagina, setPagina] = useState(1);

    const periodoInvalido =
        !!filtros.inicio && !!filtros.fim && filtros.inicio > filtros.fim;
    const temFiltros =
        filtrosAplicados.situacao !== 'todas' ||
        !!filtrosAplicados.inicio ||
        !!filtrosAplicados.fim;

    const resultados = solicitacoes
        .filter((solicitacao) => {
            const dataCriacao = formatadorDataCivil.format(
                new Date(solicitacao.created_at),
            );

            return (
                (filtrosAplicados.situacao === 'todas' ||
                    solicitacao.situacao === filtrosAplicados.situacao) &&
                (!filtrosAplicados.inicio ||
                    dataCriacao >= filtrosAplicados.inicio) &&
                (!filtrosAplicados.fim || dataCriacao <= filtrosAplicados.fim)
            );
        })
        .sort(
            (a, b) =>
                Date.parse(b.created_at) - Date.parse(a.created_at) ||
                b.id - a.id,
        );

    const totalPaginas = Math.max(
        1,
        Math.ceil(resultados.length / registrosPorPagina),
    );
    const paginaAtual = Math.min(pagina, totalPaginas);
    const primeiroRegistro = (paginaAtual - 1) * registrosPorPagina;
    const registros = resultados.slice(
        primeiroRegistro,
        primeiroRegistro + registrosPorPagina,
    );

    function aplicarFiltros(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (periodoInvalido) return;

        setFiltrosAplicados(filtros);
        setPagina(1);
    }

    function limparFiltros() {
        setFiltros(filtrosIniciais);
        setFiltrosAplicados(filtrosIniciais);
        setPagina(1);
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Minhas solicitações" />

            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="space-y-1">
                        <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                            Minhas solicitações
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Consulte e acompanhe seus pedidos de reembolso.
                        </p>
                    </div>
                    <Button asChild size="lg">
                        <Link href={nova()}>
                            <Plus />
                            Nova solicitação
                        </Link>
                    </Button>
                </header>

                {mensagemConfirmacao && (
                    <Alert role="status">
                        <CheckCircle2 />
                        <AlertTitle>{mensagemConfirmacao}</AlertTitle>
                    </Alert>
                )}

                {erroReprocessamento && (
                    <Alert variant="destructive">
                        <CircleAlert />
                        <AlertTitle className="line-clamp-none">
                            {erroReprocessamento}
                        </AlertTitle>
                    </Alert>
                )}

                <section
                    aria-label="Solicitações de reembolso"
                    className="overflow-hidden rounded-xl border bg-card shadow-xs"
                >
                    <form
                        aria-label="Filtros de solicitações"
                        onSubmit={aplicarFiltros}
                        noValidate
                        className="grid gap-4 p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_minmax(0,1fr)_auto]"
                    >
                        <div className="grid min-w-0 gap-2">
                            <Label htmlFor="situacao">Situação</Label>
                            <Select
                                value={filtros.situacao}
                                onValueChange={(valor) =>
                                    setFiltros({
                                        ...filtros,
                                        situacao: valor as Filtros['situacao'],
                                    })
                                }
                            >
                                <SelectTrigger id="situacao" className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="todas">
                                        Todas as situações
                                    </SelectItem>
                                    {Object.entries(situacoes).map(
                                        ([valor, { rotulo }]) => (
                                            <SelectItem
                                                key={valor}
                                                value={valor}
                                            >
                                                {rotulo}
                                            </SelectItem>
                                        ),
                                    )}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid min-w-0 gap-2">
                            <Label htmlFor="data-inicio">Data inicial</Label>
                            <SeletorData
                                id="data-inicio"
                                valor={filtros.inicio}
                                maximo={filtros.fim || undefined}
                                aoAlterar={(valor) =>
                                    setFiltros({
                                        ...filtros,
                                        inicio: valor,
                                    })
                                }
                                aria-invalid={periodoInvalido}
                                aria-describedby={
                                    periodoInvalido ? 'erro-periodo' : undefined
                                }
                            />
                        </div>

                        <div className="grid min-w-0 gap-2">
                            <Label htmlFor="data-fim">Data final</Label>
                            <SeletorData
                                id="data-fim"
                                valor={filtros.fim}
                                minimo={filtros.inicio || undefined}
                                aoAlterar={(valor) =>
                                    setFiltros({
                                        ...filtros,
                                        fim: valor,
                                    })
                                }
                                aria-invalid={periodoInvalido}
                                aria-describedby={
                                    periodoInvalido ? 'erro-periodo' : undefined
                                }
                            />
                        </div>

                        <div className="flex flex-wrap items-end gap-2 xl:justify-end">
                            <Button type="submit" disabled={periodoInvalido}>
                                <Filter />
                                Filtrar
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={limparFiltros}
                            >
                                <X />
                                Limpar
                            </Button>
                        </div>

                        {periodoInvalido && (
                            <p
                                id="erro-periodo"
                                role="alert"
                                className="text-sm text-destructive sm:col-span-2 xl:col-span-4"
                            >
                                A data final deve ser igual ou posterior à data
                                inicial.
                            </p>
                        )}
                    </form>

                    <div className="overflow-x-auto border-y">
                        <table className="w-full min-w-[850px] text-left text-sm">
                            <thead className="bg-muted/50 text-xs font-medium text-muted-foreground">
                                <tr>
                                    <th scope="col" className="px-5 py-3">
                                        Protocolo
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Data de criação
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-3 text-right"
                                    >
                                        Valor total
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Situação
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Data de conclusão
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-5 py-3 text-right"
                                    >
                                        Ações
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {registros.map((solicitacao) => (
                                    <SolicitacaoLinha
                                        key={solicitacao.id}
                                        solicitacao={solicitacao}
                                    />
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {registros.length === 0 && (
                        <div
                            role="status"
                            className="flex min-h-72 flex-col items-center justify-center px-6 py-14 text-center"
                        >
                            <div className="mb-4 flex size-14 items-center justify-center rounded-2xl border bg-muted text-muted-foreground">
                                <ReceiptText
                                    aria-hidden="true"
                                    className="size-7"
                                />
                            </div>
                            <h2 className="text-base font-semibold">
                                {temFiltros
                                    ? 'Nenhuma solicitação encontrada'
                                    : 'Nenhuma solicitação cadastrada'}
                            </h2>
                            <p className="mt-1.5 max-w-sm text-sm leading-relaxed text-muted-foreground">
                                {temFiltros
                                    ? 'Revise o período ou a situação selecionada para encontrar suas solicitações.'
                                    : 'Seus pedidos de reembolso aparecerão aqui após a criação da primeira solicitação.'}
                            </p>
                            {temFiltros && (
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={limparFiltros}
                                    className="mt-4"
                                >
                                    Limpar filtros
                                </Button>
                            )}
                        </div>
                    )}

                    <footer className="flex flex-col items-start justify-between gap-3 border-t p-4 sm:flex-row sm:items-center sm:px-5">
                        <p
                            className="text-sm text-muted-foreground"
                            aria-live="polite"
                        >
                            {resultados.length === 0
                                ? '0 solicitações'
                                : `Exibindo ${primeiroRegistro + 1}–${Math.min(primeiroRegistro + registrosPorPagina, resultados.length)} de ${resultados.length} solicitações`}
                        </p>
                        <nav
                            aria-label="Paginação"
                            className="flex items-center gap-2"
                        >
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={paginaAtual === 1}
                                onClick={() => setPagina(paginaAtual - 1)}
                                aria-label="Página anterior"
                            >
                                <ChevronLeft />
                                <span className="hidden sm:inline">
                                    Anterior
                                </span>
                            </Button>
                            <span className="px-1 text-sm whitespace-nowrap text-muted-foreground">
                                Página {paginaAtual} de {totalPaginas}
                            </span>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={paginaAtual === totalPaginas}
                                onClick={() => setPagina(paginaAtual + 1)}
                                aria-label="Próxima página"
                            >
                                <span className="hidden sm:inline">
                                    Próxima
                                </span>
                                <ChevronRight />
                            </Button>
                        </nav>
                    </footer>
                </section>
            </div>
        </AppLayout>
    );
}
