import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import IndicadorEtapasSolicitacao from '@/components/indicador-etapas-solicitacao';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { formatarValorEmReais } from '@/lib/valores-monetarios';
import { dashboard } from '@/routes';
import { despesas, identificacao, revisao } from '@/routes/solicitacoes';
import type { BreadcrumbItem } from '@/types';

export default function Revisao({
    protocolo,
    totalCentavos,
}: {
    protocolo: string;
    totalCentavos: number;
}) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Minhas solicitações', href: dashboard() },
        { title: 'Revisão', href: revisao(protocolo) },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Revisão da solicitação" />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <header className="space-y-1">
                    <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                        Nova solicitação de reembolso
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Protocolo{' '}
                        <span className="font-mono text-xs">{protocolo}</span>
                    </p>
                </header>

                <IndicadorEtapasSolicitacao
                    etapaAtual={3}
                    acoes={{
                        1: () => router.get(identificacao.url(protocolo)),
                        2: () => router.get(despesas.url(protocolo)),
                    }}
                />
                <Card>
                    <CardHeader>
                        <CardTitle>
                            <h2 className="text-lg">Revisão</h2>
                        </CardTitle>
                        <CardDescription>
                            A identificação e as despesas estão salvas. A
                            conferência e confirmação serão integradas no
                            próximo incremento.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-5">
                        <div className="space-y-1">
                            <p className="text-sm text-muted-foreground">
                                Valor total solicitado
                            </p>
                            <p className="text-2xl font-semibold tabular-nums">
                                {formatarValorEmReais(totalCentavos)}
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-2 border-t pt-4">
                            <Button variant="outline" asChild>
                                <Link href={despesas(protocolo)}>
                                    <ArrowLeft />
                                    Voltar
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href={dashboard()}>
                                    <Save />
                                    Sair do rascunho
                                </Link>
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
