import { useQuery } from "@tanstack/react-query";
import { useGET } from "@/hooks/useApi";
import { superAdminAxios } from "@/contexts/SuperAdminContext";
import { ApiRoutes } from "@/enums/ApiRoutesEnum";
import { ISalesByWeekday, ISalesByWeekdayParams } from "@/models/ISalesByWeekday";

const clientUrl = `${ApiRoutes.Statistics}/sales-by-weekday`;
const SUPER_ADMIN_QUERY_KEY = "super-admin-sales-by-weekday";

// Sin keepPreviousData: nunca se muestran resultados de otros filtros u otro negocio mientras carga.
export const useSalesByWeekday = (params: ISalesByWeekdayParams) =>
    useGET<ISalesByWeekday>({
        url: clientUrl,
        nameQuery: clientUrl,
        filters: params,
    });

export const useSuperAdminSalesByWeekday = (tenantId: number, params: ISalesByWeekdayParams) =>
    useQuery<ISalesByWeekday>({
        queryKey: [SUPER_ADMIN_QUERY_KEY, tenantId, params],
        queryFn: async () => {
            const res = await superAdminAxios.get(`${ApiRoutes.SuperAdminTenant}/${tenantId}/sales-by-weekday`, { params });
            return res.data.data as ISalesByWeekday;
        },
        retry: false,
        refetchOnWindowFocus: false,
    });
