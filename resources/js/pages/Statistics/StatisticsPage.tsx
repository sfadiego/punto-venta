import { useStatisticsPage } from "./useStatisticsPage";
import { StatisticsHeader } from "./partials/StatisticsHeader";
import { StatisticsSummaryCards } from "./partials/StatisticsSummaryCards";
import { StatisticsEmptyState } from "./partials/StatisticsEmptyState";
import { BestSellerSection } from "./partials/BestSellerSection";
import { SalesWeekdayAnalysis } from "@/components/salesByWeekday/SalesWeekdayAnalysis";
import { useSalesByWeekdaySection } from "./useSalesByWeekdaySection";
import { TopDebtorsWidget } from "./partials/TopDebtorsWidget";
import { DebtorsSection } from "./partials/DebtorsSection/DebtorsSection";
import { SlowMovingProductsSection } from "./partials/SlowMovingProducts/SlowMovingProductsSection";

export default function StatisticsPage() {
    const salesByWeekday = useSalesByWeekdaySection();
    const {
        month,
        formattedMonth,
        bestSellers,
        isLoading,
        totalVentas,
        cajaAbierta,
        handleMonthChange,
        topProduct,
        averageTicketLabel,
        ordersCount,
        totalReturns,
        sellByWeight,
        showSlowMoving,
        showDebtors,
    } = useStatisticsPage();

    return (
        <div className="px-5 py-6 max-w-5xl mx-auto">
            <StatisticsHeader formattedMonth={formattedMonth} month={month} onMonthChange={handleMonthChange} />

            {isLoading ? (
                <div className="flex justify-center items-center py-24">
                    <div className="w-8 h-8 border-2 border-amber-500 border-t-transparent rounded-full animate-spin" />
                </div>
            ) : bestSellers.length === 0 ? (
                <StatisticsEmptyState />
            ) : (
                <div className="space-y-5">
                    <StatisticsSummaryCards
                        month={month}
                        cajaAbierta={cajaAbierta}
                        totalVentas={totalVentas}
                        topProduct={topProduct}
                        averageTicketLabel={averageTicketLabel}
                        ordersCount={ordersCount}
                        totalReturns={totalReturns}
                        rankingCount={bestSellers.length}
                    />

                    <BestSellerSection data={bestSellers} />
                </div>
            )}

            {/* Fuera de la condición de más vendidos: el análisis se muestra aunque no haya productos. */}
            <div className="mt-5">
                <SalesWeekdayAnalysis {...salesByWeekday} />
            </div>

            {sellByWeight && (
                <div className="mt-5">
                    <TopDebtorsWidget />
                </div>
            )}

            {showDebtors && (
                <div className="mt-5">
                    <DebtorsSection />
                </div>
            )}

            {showSlowMoving && (
                <div className="mt-5">
                    <SlowMovingProductsSection />
                </div>
            )}
        </div>
    );
}
