interface SalesAnalysisStateProps {
    isLoading: boolean;
    isError: boolean;
    isEmpty: boolean;
    onRetry: () => void;
}

/** Carga, error con reintento o vacío; no pinta nada cuando hay un resultado que mostrar. */
export const SalesAnalysisState = ({ isLoading, isError, isEmpty, onRetry }: SalesAnalysisStateProps) => {
    if (isLoading) {
        return (
            <div className="flex justify-center items-center py-16" role="status" aria-label="Cargando">
                <div className="w-8 h-8 border-2 border-amber-500 border-t-transparent rounded-full animate-spin" />
            </div>
        );
    }

    if (isError) {
        return (
            <div className="py-10 text-center space-y-3" role="alert">
                <p className="text-sm text-stone-600">No se pudo cargar el análisis. Revisa tu conexión e inténtalo de nuevo.</p>
                <button
                    type="button"
                    onClick={onRetry}
                    className="px-4 py-2 rounded-xl bg-stone-900 text-white text-sm font-medium hover:bg-stone-700 transition-colors"
                >
                    Reintentar
                </button>
            </div>
        );
    }

    if (isEmpty) {
        return (
            <p className="py-10 text-center text-sm text-stone-500">
                No hay días con movimiento en los días seleccionados. Prueba con otro periodo o con más días de la semana.
            </p>
        );
    }

    return null;
};
