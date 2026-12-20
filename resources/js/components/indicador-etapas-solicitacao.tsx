import { cn } from '@/lib/utils';

const etapas = ['Identificação', 'Despesas', 'Revisão'];

export default function IndicadorEtapasSolicitacao({
    etapaAtual,
}: {
    etapaAtual: 1 | 2 | 3;
}) {
    return (
        <nav aria-label="Etapas da solicitação">
            <ol className="grid gap-2 sm:grid-cols-3 sm:gap-4">
                {etapas.map((etapa, indice) => (
                    <li
                        key={etapa}
                        aria-current={
                            indice + 1 === etapaAtual ? 'step' : undefined
                        }
                        className={cn(
                            'flex items-center gap-3 rounded-xl border p-3 sm:flex-col sm:items-start sm:p-4 lg:flex-row lg:items-center',
                            indice + 1 === etapaAtual
                                ? 'border-primary bg-card text-foreground'
                                : 'bg-muted/40 text-muted-foreground',
                        )}
                    >
                        <span
                            className={cn(
                                'flex size-9 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                                indice + 1 === etapaAtual
                                    ? 'bg-primary text-primary-foreground'
                                    : 'border bg-background',
                            )}
                        >
                            {indice + 1}
                        </span>
                        <div className="min-w-0">
                            <p className="text-xs text-muted-foreground">
                                Etapa {indice + 1}
                            </p>
                            <p className="text-sm font-medium">{etapa}</p>
                        </div>
                    </li>
                ))}
            </ol>
        </nav>
    );
}
